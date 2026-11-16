/**
 * Erapex Shipping Validate & Save Handler
 */

(function($) {
    'use strict';
    
    window.ErapexShipping = window.ErapexShipping || {};
    
    ErapexShipping.ValidateSave = {
        
        init: function() {
            this.bindEvents();
        },
        
        bindEvents: function() {
            var self = this;
            $('#erapex-validate-save').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.validateAndSave();
                return false;
            });
        },
        
        validateAndSave: function() {
            var self = this;
            var updateResult = ErapexShipping.Admin.updateRulesJson();
            
            if (updateResult.hasErrors) {
                this.showError('Please fix validation errors before saving.');
                return;
            }
            
            var rulesData = $('#shipping_rules_data').val();
            var instanceId = this.getInstanceId();
            var title = $('input[name="woocommerce_erapex_shipping_title"]').val();
            var taxStatus = $('select[name="woocommerce_erapex_shipping_tax_status"]').val();

            if (!rulesData) {
                this.showError('No rule data found.');
                return;
            }
            
            this.showLoading();
            
            $.ajax({
                url: erapex_shipping_params.ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'erapex_shipping_ajax_save_rules',
                    nonce: erapex_shipping_params.nonce,
                    rules_data: rulesData,
                    instance_id: instanceId,
                    title: title,
                    tax_status: taxStatus
                },
                success: function(response) {
                    self.hideLoading();
                    if (response.success) {
                        // Update snapshot to match saved state
                        $('#erapex-saved-rules-data').val($('#shipping_rules_data').val());

                        self.showSuccess('Rules validated and saved successfully!');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    } else {
                        self.showValidationErrors(response.data);
                    }
                },
                error: function(xhr, status, error) {
                    self.hideLoading();
                    self.showError('Validation error: ' + error);
                    console.error('ValidateSave AJAX error:', xhr.responseText);
                }
            });
        },
        
    showValidationErrors: function(data) {
        var self = this;
        var $container = $('#erapex-save-feedback');
        if (!$container.length) {
            $container = $('<div id="erapex-save-feedback"></div>').insertAfter('.erapex-rules-bottom-toolbar');
        }
        $container.empty();

        var conflicts = Array.isArray(data.conflicts) ? data.conflicts : [];
        var errors = Array.isArray(data.errors) ? data.errors : [];
        var detailedConflicts = Array.isArray(data.detailed_conflicts) ? data.detailed_conflicts : [];
        var conflictCount = conflicts.length;
        var errorCount = errors.length;
        var totalIssues = conflictCount + errorCount;

        if (isNaN(totalIssues)) totalIssues = 0;

        if (totalIssues === 0 && data.message) {
            $container.append(
                '<div class="notice notice-error erapex-save-errors"><p>' + self.escapeHtml(data.message) + '</p></div>'
            );
            return;
        }

        if (totalIssues === 0) return;

        var summaryHtml = '<span class="dashicons dashicons-warning" style="color:#dc3232;"></span> ';
        summaryHtml += '<strong>' + totalIssues + ' issue(s) detected</strong> ';
        summaryHtml += '<a href="#" class="erapex-view-details">View details</a>';

        var $summary = $('<div>', {
            'class': 'erapex-quick-summary',
            'id': 'erapex-summary-' + Date.now()
        }).html(summaryHtml);

        var $details = $('<div>', {
            'class': 'erapex-save-errors',
            'style': 'display: none;'
        });

        if (errorCount > 0) {
            $details.append('<p><strong>Validation Errors:</strong></p>');
            var $errorUl = $('<ul>');
            errors.forEach(function(error) {
                $errorUl.append('<li>' + self.escapeHtml(error) + '</li>');
            });
            $details.append($errorUl);
        }

        if (conflictCount > 0) {
            $details.addClass('is-warning');
            $details.append('<p><strong>Rule Conflicts Detected:</strong></p>');
            var $conflictUl = $('<ul>');
            conflicts.forEach(function(conflict) {
                $conflictUl.append('<li>' + self.escapeHtml(conflict) + '</li>');
            });
            $details.append($conflictUl);
        }

        $details.append('<p><em>Conflicts may cause unexpected shipping calculations. Please fix the issues above and try again.</em></p>');

        if (detailedConflicts.length > 0) {
            var $buttonContainer = $('<div>', { 'style': 'margin-top: 15px;' });
            var $toggleBtn = $('<button>', {
                'type': 'button',
                'class': 'button button-small erapex-toggle-highlight',
                'data-highlighted': 'false'
            }).html('<span class="dashicons dashicons-visibility"></span> Highlight Conflicts');
            $buttonContainer.append($toggleBtn);
            $details.append($buttonContainer);
        }

        // Insert into #erapex-save-feedback (same row, stacked)
        $container.append($summary);
        $container.append($details);

        $summary.find('.erapex-view-details').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $link = $(this);
            var $detailsPanel = $link.closest('.erapex-quick-summary').next('.erapex-save-errors');
            if ($detailsPanel.is(':visible')) {
                $detailsPanel.slideUp(300, function() { $link.text('View details'); });
            } else {
                $detailsPanel.slideDown(300, function() { $link.text('Hide details'); });
            }
            return false;
        });

        if (detailedConflicts.length > 0) {
            $details.find('.erapex-toggle-highlight').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $btn = $(this);
                var isHighlighted = $btn.data('highlighted') === true;
                if (isHighlighted) {
                    self.clearHighlights();
                    $btn.html('<span class="dashicons dashicons-visibility"></span> Highlight Conflicts');
                    $btn.data('highlighted', false);
                } else {
                    self.highlightConflictingRules(detailedConflicts);
                    $btn.html('<span class="dashicons dashicons-hidden"></span> Hide Highlights');
                    $btn.data('highlighted', true);
                }
                return false;
            });
        }

        $('html, body').animate({
            scrollTop: $summary.offset().top - 100
        }, 500);
    },
        
        highlightConflictingRules: function(detailedConflicts) {
            this.clearHighlights();
            var conflictIndices = {};
            detailedConflicts.forEach(function(conflict) {
                conflictIndices[conflict.rule_index] = true;
                if (conflict.conflicting_with) {
                    conflictIndices[conflict.conflicting_with] = true;
                }
            });
            Object.keys(conflictIndices).forEach(function(index) {
                var $row = $('.erapex-rule-row[data-index="' + index + '"]');
                $row.addClass('erapex-conflict-high');
            });
        },
        
        clearHighlights: function() {
            $('.erapex-rule-row').removeClass('erapex-conflict-high erapex-conflict-medium erapex-conflict-low');
        },
        
    showSuccess: function(message) {
        var $container = $('#erapex-save-feedback');
        if (!$container.length) {
            $container = $('<div id="erapex-save-feedback"></div>').insertAfter('.erapex-rules-bottom-toolbar');
        }
        $container.empty();
        var $successDiv = $('<div>', {
            'class': 'erapex-save-success'
        }).html('<p><span class="dashicons dashicons-yes-alt"></span> ' + this.escapeHtml(message) + '</p>');
        $container.append($successDiv);
        setTimeout(function() {
            $successDiv.fadeOut(300, function() { $(this).remove(); });
        }, 3000);
    },

    showError: function(message) {
        var $container = $('#erapex-save-feedback');
        if (!$container.length) {
            $container = $('<div id="erapex-save-feedback"></div>').insertAfter('.erapex-rules-bottom-toolbar');
        }
        $container.empty();
        var $errorDiv = $('<div>', {
            'class': 'erapex-save-errors'
        }).html('<p><span class="dashicons dashicons-warning"></span> ' + this.escapeHtml(message) + '</p>');
        $container.append($errorDiv);
        $('html, body').animate({ scrollTop: $errorDiv.offset().top - 100 }, 500);
    },

    showLoading: function() {
        var $container = $('#erapex-save-feedback');
        if (!$container.length) {
            $container = $('<div id="erapex-save-feedback"></div>').insertAfter('.erapex-rules-bottom-toolbar');
        }
        $container.empty();
        $('#erapex-validate-save').prop('disabled', true);
        var $loading = $('<div>', {
            'class': 'erapex-save-loading',
            'html': '<span class="spinner is-active"></span><span>Validating rules... please wait.</span>'
        });
        $container.append($loading);
    },

    hideLoading: function() {
        var $container = $('#erapex-save-feedback');
        if ($container.length) {
            $container.empty();
        }
        $('#erapex-validate-save').prop('disabled', false);
    },
        
        getInstanceId: function() {
            var match = window.location.href.match(/instance_id=(\d+)/);
            return match ? parseInt(match[1]) : 0;
        },
        
        escapeHtml: function(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };
    
    $(document).ready(function() {
        if (typeof erapex_shipping_params !== 'undefined') {
            setTimeout(function() { ErapexShipping.ValidateSave.init(); }, 500);
        } else {
            console.error('ValidateSave: erapex_shipping_params not found');
        }
    });
    
})(jQuery);