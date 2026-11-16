/**
 * Erapex Shipping Import/Export - Base
 * 
 * JSON import/export functionality.
 *
 * @package Erapex_Shipping
 */

(function($) {
    'use strict';
    
    window.ErapexShipping = window.ErapexShipping || {};
    
    ErapexShipping.ImportExport = {
        
        currentAction: null,
        initialized: false,
        
        /**
         * Initialize dialog functionality
         */
        init: function() {
            if (this.initialized) return;
            this.initialized = true;
            
            this.bindEvents();
        },
        
        /**
         * Bind dialog events
         */
        bindEvents: function() {
            var self = this;
            
            $(document).off('click.importExport');
            
            $(document).on('click.importExport', '.erapex-import-rules', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.showDialog('import');
            });
            
            $(document).on('click.importExport', '.erapex-export-rules', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.showDialog('export');
            });
            
            $(document).on('click.importExport', '.erapex-apply-bulk-action', function(e) {
                var action = $('.erapex-bulk-action-select').val();
                if (action === 'import' || action === 'export') {
                    e.preventDefault();
                    e.stopPropagation();
                    self.showDialog(action);
                }
            });
        },
        
        /**
         * Show unified import/export dialog
         *
         * @param {string} action - 'import' or 'export'
         */
        showDialog: function(action) {
            this.currentAction = action;
            
            var i18n = erapex_shipping_params.i18n || {};
            
            var title = action === 'import' ? 
                (i18n.import_rules || 'Import Rules') : 
                (i18n.export_rules || 'Export Rules');
            
            var description = action === 'import' ?
                (i18n.import_rules_desc || 'Upload a JSON file containing shipping rules.') :
                (i18n.export_rules_desc || 'Export shipping rules to JSON format.');
            
            var selectedCount = $('.erapex-rule-checkbox:checked').length;
            var totalCount = $('.erapex-rule-row').length;
            var exportScopeText = '';
            
            if (action === 'export') {
                var hasUnsavedChanges = false;
                var rulesData = $('#shipping_rules_data').val();
                
                if (rulesData) {
                    try {
                        var data = JSON.parse(rulesData);
                        var savedCount = data.rules ? data.rules.length : 0;
                        hasUnsavedChanges = (totalCount !== savedCount);
                    } catch (e) {
                        // Ignore parse errors
                    }
                }
                
                if (selectedCount > 0) {
                    exportScopeText = '<div class="erapex-export-scope">' +
                        '<strong>' + (i18n.export_scope || 'Export Scope:') + '</strong><br>' +
                        '<span>' + selectedCount + ' ' + (selectedCount === 1 ? 
                            (i18n.rule_selected || 'rule selected') : 
                            (i18n.rules_selected || 'rules selected')) + 
                        ' (of ' + totalCount + ' total)</span>';
                    
                    if (hasUnsavedChanges) {
                        exportScopeText += '<p class="unsaved-warning">' +
                            'Includes unsaved changes. Export will use current view.</p>';
                    }
                    
                    exportScopeText += '</div>';
                } else {
                    exportScopeText = '<div class="erapex-export-scope">' +
                        '<strong>' + (i18n.export_scope || 'Export Scope:') + '</strong><br>' +
                        '<span>' + (i18n.all_rules || 'All rules') + ' (' + totalCount + ' from current view)</span>';
                    
                    if (hasUnsavedChanges) {
                        exportScopeText += '<p class="unsaved-warning">' +
                            'Includes unsaved changes. Export will use current view.</p>';
                    }
                    
                    exportScopeText += '</div>';
                }
            }
            
            var formatSection = `
                <div class="erapex-format-selection">
                    <label class="format-label">${i18n.file_format || 'Format:'}</label>
                    <label class="erapex-format-option">
                        <input type="radio" name="file_format" value="json" checked>
                        <span>${i18n.json_format || 'JSON'}</span>
                    </label>
                </div>
            `;
            
            var fileUploadSection = action === 'import' ?
                '<div class="erapex-file-upload">' +
                '<input type="file" name="erapex_import_file" id="erapex-import-file" accept=".json">' +
                '<div id="erapex-file-preview" class="file-preview">' +
                '<strong>' + (i18n.file_preview || 'File Preview:') + '</strong>' +
                '<pre class="preview-content"></pre>' +
                '</div>' +
                '</div>' : '';
            
            var importModeSection = action === 'import' ?
                '<div class="erapex-import-mode">' +
                '<label class="mode-label">' + (i18n.import_mode || 'Import Mode:') + '</label>' +
                '<label class="mode-option">' +
                '<input type="radio" name="import_mode" value="replace" checked> ' +
                (i18n.replace_existing || 'Replace existing rules') + 
                '</label>' +
                '<label class="mode-option">' +
                '<input type="radio" name="import_mode" value="append"> ' +
                (i18n.append_to_existing || 'Append to existing rules') + 
                '</label>' +
                '</div>' : '';
            
            var submitButtonText = action === 'import' ? 
                (i18n.import || 'Import') : 
                (i18n.export || 'Export');
            
            var dialogHtml = '<div id="erapex-import-export-dialog" class="erapex-modal" style="display: none;">' +
                           '<div class="erapex-modal-content">' +
                           '<div class="dialog-header">' +
                           '<h3 class="dialog-title">' + title + '</h3>' +
                           '<button type="button" class="erapex-close-dialog close-btn">&times;</button>' +
                           '</div>' +
                           '<p class="dialog-description">' + description + '</p>' +
                           
                           (action === 'export' ? exportScopeText : '') +
                           
                           formatSection +
                           
                           fileUploadSection +
                           importModeSection +
                           
                           '<div class="dialog-actions">' +
                           '<button type="button" class="button button-primary dialog-submit">' + submitButtonText + '</button>' +
                           '<button type="button" class="button dialog-cancel">' + (i18n.cancel || 'Cancel') + '</button>' +
                           '</div>' +
                           
                           '<div id="dialog-results" class="dialog-results"></div>' +
                           '</div>' +
                           '</div>';
            
            $('#erapex-import-export-dialog').remove();
            $('body').append(dialogHtml);
            $('#erapex-import-export-dialog').fadeIn(200);
            
            this.bindDialogEvents();
        },
        
        /**
         * Bind events for import/export dialog
         */
        bindDialogEvents: function() {
            var self = this;
            var $dialog = $('#erapex-import-export-dialog');
            var action = this.currentAction;
            
            $dialog.find('.close-btn, .dialog-cancel').off('click').on('click', function(e) {
                e.preventDefault();
                $dialog.fadeOut(200, function() {
                    $(this).remove();
                });
            });
            
            $dialog.off('click').on('click', function(e) {
                if ($(e.target).is('#erapex-import-export-dialog')) {
                    $dialog.fadeOut(200, function() {
                        $(this).remove();
                    });
                }
            });
            
            if (action === 'import') {
                $dialog.find('#erapex-import-file').off('change').on('change', function(e) {
                    var file = e.target.files[0];
                    if (!file) return;
                    
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        var $preview = $dialog.find('#erapex-file-preview .preview-content');
                        var content = e.target.result;
                        
                        var lines = content.split('\n');
                        var previewLines = lines.slice(0, 10).join('\n');
                        
                        var header = 'JSON Preview (showing first 10 of ' + lines.length + ' lines):\n';
                        $preview.text(header + previewLines + (lines.length > 10 ? '\n...' : ''));
                        
                        $dialog.find('#erapex-file-preview').show();
                    };
                    reader.readAsText(file);
                });
            }
            
            $dialog.find('.dialog-submit').off('click').on('click', function(e) {
                e.preventDefault();
                if (action === 'import') {
                    self.processImport();
                } else {
                    self.processExport();
                }
            });
        },
        
        /**
         * Show loading indicator
         */
        showProcessing: function(action, hasUnsaved) {
            var $dialog = $('#erapex-import-export-dialog');
            var i18n = erapex_shipping_params.i18n || {};
            
            var message = '';
            if (action === 'import') {
                message = 'Importing rules...';
            } else {
                message = 'Exporting rules...';
                if (hasUnsaved) {
                    message += ' (includes unsaved changes)';
                }
            }
            
            $dialog.find('.dialog-results').html(
                '<div class="dialog-loading">' +
                '<span class="spinner is-active"></span>' +
                '<span>' + message + '</span>' +
                '</div>'
            ).show();
        },
        
        /**
         * Hide loading indicator
         */
        hideProcessing: function() {
            $('#erapex-import-export-dialog .dialog-results').empty().hide();
        },
        
        /**
         * Process import operation
         */
        processImport: function() {
            var $dialog = $('#erapex-import-export-dialog');
            var fileInput = $dialog.find('#erapex-import-file')[0];
            var importMode = $dialog.find('input[name="import_mode"]:checked').val();
            var i18n = erapex_shipping_params.i18n || {};
            var self = this;
            var errorDisplayed = false;
            
            if (!fileInput || !fileInput.files.length) {
                this.showDialogError(i18n.select_file_to_import || 'Please select a file to import.');
                return;
            }
            
            this.processJSONImport();
        },
        
        /**
         * Process JSON import
         */
        processJSONImport: function() {
            var $dialog = $('#erapex-import-export-dialog');
            var fileInput = $dialog.find('#erapex-import-file')[0];
            var importMode = $dialog.find('input[name="import_mode"]:checked').val();
            var i18n = erapex_shipping_params.i18n || {};
            var self = this;
            var errorDisplayed = false;
            
            var file = fileInput.files[0];
            var fileName = file.name;
            
            var reader = new FileReader();
            
            reader.onload = function(e) {
                try {
                    var importContent = e.target.result;
                    
                    self.showProcessing('import', false);
                    
                    var instance_id = 0;
                    var instanceMatch = window.location.href.match(/instance_id=(\d+)/);
                    if (instanceMatch) {
                        instance_id = parseInt(instanceMatch[1]);
                    }
                    
                    var nonce = erapex_shipping_params.nonce;
                    
                    var formData = new FormData();
                    formData.append('action', 'erapex_shipping_import_rules');
                    formData.append('instance_id', instance_id);
                    formData.append('file_type', 'json');
                    formData.append('import_mode', importMode);
                    formData.append('nonce', nonce);
                    formData.append('filename', fileName);
                    formData.append('import_data', importContent);
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            self.hideProcessing();
                            
                            if (response && response.success) {
                                var validCount = response.data.valid_count || 0;
                                
                                if (importMode === 'replace') {
                                    self.replaceRulesWithImport(response.data.valid_rules);
                                } else {
                                    self.appendRulesFromImport(response.data.valid_rules);
                                }
                                
                                self.showDialogSuccess(
                                    (i18n.import_successful || 'Import Successful!') + '<br>' +
                                    (i18n.imported_rules_count || 'Imported %d rules.').replace('%d', validCount)
                                );
                                
                                fileInput.value = '';
                                $dialog.find('#erapex-file-preview').hide();
                                
                            } else {
                                if (!errorDisplayed) {
                                    var errorMsg = response?.data?.message || 'Unknown error';
                                    if (response?.data?.conflicts) {
                                        errorMsg += '<br><br><strong>Conflicts detected:</strong><br>' + 
                                                   response.data.conflicts.join('<br>');
                                    }
                                    self.showDialogError(errorMsg);
                                    errorDisplayed = true;
                                }
                            }
                        },
                        error: function(xhr, status, error) {
                            self.hideProcessing();
                            
                            if (!errorDisplayed) {
                                var errorMsg = i18n.ajax_error || 'Connection error';
                                if (xhr.responseText) {
                                    try {
                                        var resp = JSON.parse(xhr.responseText);
                                        errorMsg = resp.data?.message || errorMsg;
                                    } catch(e) {
                                        errorMsg += ': ' + error;
                                    }
                                }
                                self.showDialogError(errorMsg);
                                errorDisplayed = true;
                            }
                        }
                    });
                    
                } catch (error) {
                    self.hideProcessing();
                    
                    if (!errorDisplayed) {
                        self.showDialogError('Error reading file: ' + error.message);
                        errorDisplayed = true;
                    }
                }
            };
            
            reader.onerror = function(e) {
                self.hideProcessing();
                self.showDialogError('Error reading file: ' + (e.target?.error?.message || 'Unknown error'));
            };
            
            reader.readAsText(file);
        },
        
        /**
         * Process export operation
         */
        processExport: function() {
            var $dialog = $('#erapex-import-export-dialog');
            var i18n = erapex_shipping_params.i18n || {};
            var self = this;
            
            if (ErapexShipping.Admin) {
                ErapexShipping.Admin.updateRulesJson();
            }
            
            this.processJSONExport();
        },
        
        /**
         * Process JSON export
         */
        processJSONExport: function() {
            var $dialog = $('#erapex-import-export-dialog');
            var i18n = erapex_shipping_params.i18n || {};
            var self = this;
            
            var rulesData = $('#shipping_rules_data').val();
            var currentRules = [];
            var uiRuleCount = $('.erapex-rule-row').length;
            var hasUnsavedChanges = false;
            
            try {
                var data = JSON.parse(rulesData);
                currentRules = data.rules || [];
                hasUnsavedChanges = (uiRuleCount !== currentRules.length);
            } catch (e) {
                // Silent fail
            }
            
            var selectedIndices = [];
            $('.erapex-rule-checkbox:checked').each(function() {
                var index = parseInt($(this).val());
                if (!isNaN(index)) {
                    selectedIndices.push(index);
                }
            });
            
            var rulesToExport = [];
            
            if (selectedIndices.length > 0) {
                selectedIndices.forEach(function(index) {
                    var $row = $('.erapex-rule-row[data-index="' + index + '"]');
                    if ($row.length && ErapexShipping.BulkActions) {
                        var rule = ErapexShipping.BulkActions.getRuleDataFromRow($row);
                        rulesToExport.push(rule);
                    }
                });
            } else {
                rulesToExport = currentRules;
            }
            
            if (hasUnsavedChanges) {
                alert('Note: You have unsaved changes. The export will include these changes.');
            }
            
            self.showProcessing('export', rulesToExport.length, hasUnsavedChanges);
            
            var instance_id = 0;
            var instanceMatch = window.location.href.match(/instance_id=(\d+)/);
            if (instanceMatch) {
                instance_id = parseInt(instanceMatch[1]);
            }
            
            var nonce = erapex_shipping_params.nonce;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'erapex_shipping_export_rules',
                    instance_id: instance_id,
                    export_type: 'json',
                    rules_data: JSON.stringify(rulesToExport),
                    nonce: nonce
                },
                success: function(response) {
                    self.hideProcessing();
                    
                    if (response.success) {
                        self.downloadExportedFile(response, 'json');
                        
                        var rulesCount = response.data.rules_count || rulesToExport.length;
                        var successMessage = (i18n.export_successful || 'Export Successful!') + '<br>' +
                                            rulesCount + ' ' + (rulesCount === 1 ? 'rule' : 'rules') + ' exported';
                        
                        if (hasUnsavedChanges) {
                            successMessage += '<br><small>(Includes unsaved changes)</small>';
                        }
                        
                        self.showDialogSuccess(successMessage);
                        
                        if (ErapexShipping.BulkActions) {
                            ErapexShipping.BulkActions.clearSelection();
                        }
                        
                    } else {
                        var errorMsg = response.data ? response.data.message : 'Unknown error';
                        self.showDialogError(
                            (i18n.export_failed || 'Export Failed') + '<br>' + errorMsg
                        );
                    }
                },
                error: function(xhr, status, error) {
                    self.hideProcessing();
                    var errorMsg = i18n.ajax_error || 'Connection error: ' + error;
                    self.showDialogError(errorMsg);
                }
            });
        },
        
        /**
         * Download exported file using Blob API
         */
        downloadExportedFile: function(response, format) {
            var content = JSON.stringify(response.data.export_data, null, 2);
            var blob = new Blob([content], { type: 'application/json;charset=utf-8' });
            var url = window.URL.createObjectURL(blob);
            
            var link = document.createElement('a');
            link.href = url;
            link.download = response.data.filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            window.URL.revokeObjectURL(url);
        },
        
        /**
         * Replace existing rules with imported rules
         */
        replaceRulesWithImport: function(importedRules) {
            if (!Array.isArray(importedRules)) return;

            // 1. Cancel pending debounce
            if (ErapexShipping.Admin && ErapexShipping.Admin.updateDebounceTimer) {
                clearTimeout(ErapexShipping.Admin.updateDebounceTimer);
                ErapexShipping.Admin.updateDebounceTimer = null;
            }

            // 2. Clear DOM
            $('.erapex-rule-row').remove();
            $('.erapex-no-rules').remove();

            // 3. Build new rules with _id
            var newRules = importedRules.map(function(rule) {
                var r = $.extend({}, rule);
                if (!r._id || String(r._id).indexOf('erapex_tmp_') === 0) {
                    r._id = 'erapex_tmp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                }
                return r;
            });

            // 4. Directly write hidden field — NO updateRulesJson() call
            var newJson = JSON.stringify({
                version: erapex_shipping_params.version,
                rules: newRules
            });
            $('#shipping_rules_data').val(newJson);
            $('#erapex-saved-rules-data').val(newJson);

            // 5. Render rows
            newRules.forEach(function(rule, index) {
                if (ErapexShipping.Admin) {
                   ErapexShipping.Admin.addRuleRow(rule, index);
                }
           });

            // 6. Re-write after rendering (in case any event overwrote it)
            $('#shipping_rules_data').val(newJson);
            $('#erapex-saved-rules-data').val(newJson);

            // 7. Update totals
            $('#erapex-total-rules').val(newRules.length);
            if (ErapexShipping.Pagination) {
                ErapexShipping.Pagination.totalRules = newRules.length;
                ErapexShipping.Pagination.totalPages = Math.ceil(newRules.length / ErapexShipping.Pagination.perPage) || 1;
                ErapexShipping.Pagination.updatePaginationInfo();
                ErapexShipping.Pagination.renderPaginationLinks();
            }

            if (ErapexShipping.BulkActions) {
                ErapexShipping.BulkActions.clearSelection();
            }
        },
        
        /**
         * Append imported rules to existing rules
         */
        appendRulesFromImport: function(importedRules) {
            if (!Array.isArray(importedRules)) {
                return;
            }
            
            var currentCount = $('.erapex-rule-row').length;
            
            importedRules.forEach(function(rule, index) {
                if (ErapexShipping.Admin) {
                    ErapexShipping.Admin.removeEmptyStateRow();
                    ErapexShipping.Admin.addRuleRow(rule, currentCount + index);
                }
            });
            
            if (ErapexShipping.Admin) {
                ErapexShipping.Admin.updateRulesJson();
            }
            if (ErapexShipping.BulkActions) {
                ErapexShipping.BulkActions.clearSelection();
            }
        },
        
        /**
         * Show error message in dialog
         */
        showDialogError: function(message) {
            var $dialog = $('#erapex-import-export-dialog');
            var i18n = erapex_shipping_params.i18n || {};
            var title = this.currentAction === 'import' ? 
                (i18n.import_failed || 'Import Failed') : 
                (i18n.export_failed || 'Export Failed');
            
            $dialog.find('.dialog-results').html(
                '<div class="erapex-save-errors">' +
                '<p><span class="dashicons dashicons-warning"></span> <strong>' + title + '</strong></p>' +
                '<p>' + message + '</p>' +
                '</div>'
            ).show();
            
            $('html, body').animate({
                scrollTop: $dialog.find('.dialog-results').offset().top - 100
            }, 300);
        },
        
        /**
         * Show success message in dialog - unified style
         */
        showDialogSuccess: function(message) {
            var $dialog = $('#erapex-import-export-dialog');
            
            $dialog.find('.dialog-results').html(
                '<div class="erapex-save-success">' +
                '<p><span class="dashicons dashicons-yes-alt"></span> ' + message + '</p>' +
                '</div>'
            ).show();
            
            setTimeout(function() {
                $dialog.fadeOut(200, function() {
                    $(this).remove();
                });
            }, 3000);
        }
    };
    
    $(document).ready(function() {
        setTimeout(function() {
            if (ErapexShipping.ImportExport) {
                ErapexShipping.ImportExport.init();
            }
        }, 100);
    });
    
})(jQuery);