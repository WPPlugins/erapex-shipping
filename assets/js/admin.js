/**
 * Erapex Shipping Admin Core
 * 
 * Combined: Core table management + Bulk actions + Validation
 *
 * @package Erapex_Shipping
 */

(function($) {
    'use strict';
    
    window.ErapexShipping = window.ErapexShipping || {};
    
    // =====================================================================
    // 1. Core Admin - Table Management
    // =====================================================================
    ErapexShipping.Admin = {
        
        updateDebounceTimer: null,
        debounceDelay: 300,
        
        init: function() {
            this.bindEvents();
            this.initializeExistingRows();
            this.fixSelect2OnMobile();
            this.fixInputHeights();
            this.updateRulesJson();
            this.autoFillEmptyTitles();
            // After init normalization, sync snapshot to current state
            // This prevents false "unsaved changes" prompts on first page load.
            var $snapshot = $('#erapex-saved-rules-data');
            if ($snapshot.length) {
                $snapshot.val($('#shipping_rules_data').val());
            }
        },
        
        debouncedUpdate: function() {
            var self = this;
            clearTimeout(this.updateDebounceTimer);
            this.updateDebounceTimer = setTimeout(function() {
                self.updateRulesJson();
            }, this.debounceDelay);
        },
        
        bindEvents: function() {
            var self = this;
            
            $(document).on('click', '#erapex-add-first-rule', function(e) {
                e.preventDefault();
                self.removeEmptyStateRow();
                self.addRuleRow({}, 0);
                self.updateRulesJson();
            });
            
            $('#erapex-add-rule').on('click', function(e) {
                e.preventDefault();
                self.removeEmptyStateRow();
                var index = $('.erapex-rule-row').length;
                self.addRuleRow({}, index);
                self.updateRulesJson();
            });
            
            $(document).on('submit', 'form', function(e) {
                return true;
            });
            
            $(window).on('resize', this.fixSelect2OnMobile.bind(this));
        },
        
        /**
         * Initialize existing rows
         */
        initializeExistingRows: function() {
            var self = this;
            $('.erapex-rule-row').each(function() {
                var $row = $(this);
                
                // Check if this rule was auto-disabled
                var $autoDisabled = $row.find('.erapex-rule-auto-disabled');
                if ($autoDisabled.length && $autoDisabled.val() === '1') {
                    var $status = $row.find('.erapex-rule-status');
                    $status.addClass('auto-disabled');
                    // Update tooltip
                    $status.attr('title', 'Auto-disabled (conflict)');
                }
        
                self.bindRowEvents($row);
            });
    
            setTimeout(function() {
               self.initializeSelect2();
            }, 100);
        },
        
        removeEmptyStateRow: function() {
            if ($('.erapex-no-rules').length > 0) {
                $('.erapex-no-rules').remove();
            }
        },
        
        showNoRulesMessage: function() {
            $('#erapex-rules-body').html(
                '<tr class="erapex-no-rules">' +
                    '<td colspan="8">' +
                        '<div class="erapex-empty-state">' +
                            '<p>' + erapex_shipping_params.i18n.no_rules + '</p>' +
                            '<button type="button" id="erapex-add-first-rule" class="button button-primary">' +
                            '<span class="dashicons dashicons-plus"></span> ' + erapex_shipping_params.i18n.add_first_rule + 
                            '</button>' +
                        '</div>' +
                    '</td>' +
                '</tr>'
            );
        },
        
        /**
         * Generate HTML for a new rule row.
         *
         * @param {number} index    The rule index.
         * @param {Object} ruleData The rule data.
         * @return {string} HTML for the rule row.
         */
        getNewRuleRow: function(index, ruleData) {
            ruleData = $.extend({
                title: '',
                destination: 'any',
                countries: [],
                shipping_class: '',
                weight_from: 0,
                weight_to: '',
                value_from: 0,
                value_to: '',
                cost_type: 'flat',
                flat_cost: 0,
                cost_per_weight: 0,
                base_cost: 0,
                base_weight_units: 0,
                additional_per_weight: 0,
                enabled: true,
                _auto_disabled: ''
            }, ruleData);
    
            var countriesOptions = '';
            var selectedCountries = ruleData.countries || [];
    
            $.each(erapex_shipping_params.countries, function(code, name) {
                var selected = selectedCountries.includes(code) ? ' selected' : '';
                countriesOptions += '<option value="' + code + '"' + selected + '>' + name + '</option>';
            });
    
            var showCountries = ruleData.destination === 'specific' ? 'block' : 'none';
            var countriesToggle = ruleData.destination === 'specific' ? 
                '<div class="erapex-countries-toggle">' +
                '<a href="#" class="erapex-toggle-countries">' + erapex_shipping_params.i18n.select_countries + '</a>' +
                '</div>' +
                '<div class="erapex-countries-container" style="display: ' + showCountries + ';">' +
                '<select class="erapex-countries-select" multiple="multiple"></select>' +
                '</div>' : '';

            var classOptions = '<option value="">' + erapex_shipping_params.i18n.all_shipping_classes + '</option>' +
                      '<option value="no_class"' + (ruleData.shipping_class === 'no_class' ? ' selected' : '') + '>' + 
                      erapex_shipping_params.i18n.no_shipping_class + '</option>';
    
            $.each(erapex_shipping_params.shipping_classes, function(i, cls) {
                var selected = cls.slug === ruleData.shipping_class ? ' selected' : '';
                var optionText = cls.name;

                classOptions += '<option value="' + cls.slug + '"' + selected + '>' + 
                                optionText + '</option>';
            });
    
            // ================================================================
            // Determine status display based on enabled and auto_disabled
            // ================================================================
            var isEnabled = ruleData.enabled === '1' || ruleData.enabled === true || ruleData.enabled === 1;
            var isAutoDisabled = ruleData._auto_disabled === '1' || ruleData._auto_disabled === 1;
    
            // Status class: if auto-disabled, show as disabled with auto-disabled class
            var statusClass = 'disabled';
            if (isEnabled && !isAutoDisabled) {
                statusClass = 'enabled';
            } else if (isEnabled && isAutoDisabled) {
                // Should not happen (enabled + auto-disabled is invalid state)
                statusClass = 'enabled';
            } else if (!isEnabled && isAutoDisabled) {
                statusClass = 'disabled auto-disabled';
            } else {
                statusClass = 'disabled';
            }
    
            var statusIcon = isEnabled ? 'dashicons-unlock' : 'dashicons-lock';
            var statusTitle = isEnabled ? erapex_shipping_params.i18n.enabled : erapex_shipping_params.i18n.disabled;
    
            // Override title if auto-disabled
            if (isAutoDisabled && !isEnabled) {
                statusTitle = 'Auto-disabled (conflict)';
            }
    
            var costContent = '';
            if (ruleData.cost_type === 'flat') {
                costContent = '<input type="number" class="erapex-rule-input erapex-flat-cost" value="' + (ruleData.flat_cost || '0') + '" step="0.0001" min="0" placeholder="0.00" title="' + erapex_shipping_params.i18n.flat_rate + '">';
            } else if (ruleData.cost_type === 'per_weight_unit') {
                costContent = '<input type="number" class="erapex-rule-input erapex-cost-per-weight" value="' + (ruleData.cost_per_weight || '0') + '" step="0.0001" min="0" placeholder="0.00" title="' + erapex_shipping_params.i18n.per_unit + '">';
            } else if (ruleData.cost_type === 'base_plus_per_weight') {
                costContent = '<div class="erapex-cost-field">' +
                    '<input type="number" class="erapex-rule-input erapex-base-cost" value="' + (ruleData.base_cost || '0') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.base + '" title="' + erapex_shipping_params.i18n.base_cost_desc + '">' +
                    '</div>' +
                    '<div class="erapex-cost-field">' +
                    '<input type="number" class="erapex-rule-input erapex-base-weight-units" value="' + (ruleData.base_weight_units || '0') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.for_first_units + '" title="' + erapex_shipping_params.i18n.base_units_desc + '">' +
                    '</div>' +
                    '<div class="erapex-cost-field">' +
                    '<input type="number" class="erapex-rule-input erapex-additional-per-weight" value="' + (ruleData.additional_per_weight || '0') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.add_per_unit + '" title="' + erapex_shipping_params.i18n.additional_cost_desc + '">' +
                    '</div>';
            }
    
            // ================================================================
            // Hidden fields: _id and _auto_disabled
            // ================================================================
            var idHidden = '';
            if (ruleData._id) {
                idHidden = '<input type="hidden" id="_id_' + index + '" ' + 'name="erapex_rules[' + index + '][_id]" ' + 'value="' + ruleData._id + '">';
            }
    
            var autoDisabledValue = isAutoDisabled ? '1' : '0';
            var autoDisabledHidden = '<input type="hidden" ' +
                           'class="erapex-rule-auto-disabled" ' +
                           'name="erapex_rules[' + index + '][_auto_disabled]" ' +
                           'value="' + autoDisabledValue + '">';
    
            var row = '<tr class="erapex-rule-row" data-index="' + index + '">' +
                '<td class="erapex-col-checkbox" style="text-align: center;">' +
                    '<input type="checkbox" class="erapex-rule-checkbox" value="' + index + '" title="' + erapex_shipping_params.i18n.select_this_rule + '">' +
                '</td>' +
                '<td class="erapex-col-name">' +
                    '<input type="text" class="erapex-rule-input erapex-rule-name" value="' + (ruleData.title || '') + '" placeholder="' + erapex_shipping_params.i18n.rule_name + '" title="' + erapex_shipping_params.i18n.rule_name_desc + '">' +
                '</td>' +
                '<td class="erapex-col-destination">' +
                    '<select class="erapex-rule-select erapex-destination-select">' +
                        '<option value="any"' + (ruleData.destination === 'any' ? ' selected' : '') + '>' + erapex_shipping_params.i18n.any_country + '</option>' +
                        '<option value="specific"' + (ruleData.destination === 'specific' ? ' selected' : '') + '>' + erapex_shipping_params.i18n.specific_countries + '</option>' +
                    '</select>' +
                    countriesToggle +
                '</td>' +
                '<td class="erapex-col-class">' +
                    '<select class="erapex-rule-select erapex-shipping-class-select">' +
                classOptions +
                    '</select>' +
                '</td>' +
                '<td class="erapex-col-weight">' +
                    '<div class="erapex-range-container">' +
                        '<div class="erapex-range-field">' +
                            '<input type="number" class="erapex-rule-input erapex-weight-from" value="' + (ruleData.weight_from || '0') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.from_incl + '" title="' + erapex_shipping_params.i18n.weight_from_desc + '">' +
                        '</div>' +
                        '<span class="erapex-range-sep">' + erapex_shipping_params.i18n.to + '</span>' +
                        '<div class="erapex-range-field">' +
                            '<input type="number" class="erapex-rule-input erapex-weight-to" value="' + (ruleData.weight_to || '') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.to_excl + '" title="' + erapex_shipping_params.i18n.weight_to_desc + '">' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="erapex-col-value">' +
                    '<div class="erapex-range-container">' +
                        '<div class="erapex-range-field">' +
                            '<input type="number" class="erapex-rule-input erapex-value-from" value="' + (ruleData.value_from || '0') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.from_incl + '" title="' + erapex_shipping_params.i18n.value_from_desc + '">' +
                        '</div>' +
                        '<span class="erapex-range-sep">' + erapex_shipping_params.i18n.to + '</span>' +
                        '<div class="erapex-range-field">' +
                            '<input type="number" class="erapex-rule-input erapex-value-to" value="' + (ruleData.value_to || '') + '" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.to_excl + '" title="' + erapex_shipping_params.i18n.value_to_desc + '">' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="erapex-col-cost">' +
                    '<select class="erapex-rule-select erapex-cost-type">' +
                        '<option value="flat"' + (ruleData.cost_type === 'flat' ? ' selected' : '') + '>' + erapex_shipping_params.i18n.flat_rate + '</option>' +
                        '<option value="per_weight_unit"' + (ruleData.cost_type === 'per_weight_unit' ? ' selected' : '') + '>' + erapex_shipping_params.i18n.per_unit + '</option>' +
                        '<option value="base_plus_per_weight"' + (ruleData.cost_type === 'base_plus_per_weight' ? ' selected' : '') + '>' + erapex_shipping_params.i18n.base_plus_per + '</option>' +
                    '</select>' +
                    '<div class="erapex-cost-container">' + costContent + '</div>' +
                '</td>' +
                '<td class="erapex-col-actions">' +
                    '<div class="erapex-actions-container">' +
                        '<button type="button" ' +
                        'class="erapex-action-button erapex-rule-status ' + statusClass + '" ' +
                                'title="' + statusTitle + '" ' +
                                'data-enabled="' + (isEnabled ? '1' : '0') + '">' +
                            '<span class="dashicons ' + statusIcon + '"></span>' +
                        '</button>' +
                        '<input type="hidden" class="erapex-rule-id" name="erapex_rules[' + index + '][_id]" value="' + (ruleData._id || '') + '">' +
                        '<input type="hidden" ' +
                       'class="erapex-rule-enabled" ' +
                       'value="' + (isEnabled ? '1' : '0') + '">' +
                        autoDisabledHidden + 
                        '<button type="button" ' +
                        'class="erapex-action-button erapex-remove-rule" ' +
                        'title="' + erapex_shipping_params.i18n.remove_rule + '">' +
                            '<span class="dashicons dashicons-trash"></span>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>' +
            idHidden;
    
            return row;
        },

        /**
         * Add a new rule row to the table.
         *
         * @param {Object} ruleData The rule data.
         * @param {number} index    The rule index.
         */
        addRuleRow: function(ruleData, index) {
            ruleData = ruleData || {};
    
            // ================================================================
            // Ensure _auto_disabled is passed through
            // ================================================================
            if (ruleData._auto_disabled === undefined) {
                ruleData._auto_disabled = '';
            }
    
            var row = this.getNewRuleRow(index, ruleData);
            $('#erapex-rules-body').append(row);
    
            var $newRow = $('#erapex-rules-body tr:last-child');
    
            if ($newRow.length === 0) {
                return;
            }
    
            var $nameInput = $newRow.find('.erapex-rule-name');
    
            if (!$nameInput.val().trim()) {
                var ruleNumber = this.getNextRuleNumber();
                var defaultName = (erapex_shipping_params.i18n.shipping_rule || 'Rule') + ' ' + ruleNumber;
                $nameInput.val(defaultName);
            }
    
            if (ruleData.destination === 'specific' && ruleData.countries && ruleData.countries.length > 0) {
                var options = '';
                $.each(erapex_shipping_params.countries, function(code, name) {
                    var selected = (ruleData.countries && ruleData.countries.includes(code)) ? ' selected' : '';
                    options += '<option value="' + code + '"' + selected + '>' + name + '</option>';
                });
                $newRow.find('.erapex-countries-select').html(options);
            }
    
            this.bindRowEvents($newRow);
            this.initializeSelect2();
    
            $(document).trigger('erapex_rule_added');
        },
        
        getNextRuleNumber: function() {
            var maxNumber = 0;

            // Read from full data first
            try {
                var rulesData = $('#shipping_rules_data').val();
                if (rulesData) {
                    var data = JSON.parse(rulesData);
                    if (data.rules && Array.isArray(data.rules)) {
                        data.rules.forEach(function(rule) {
                            if (rule.title) {
                                var match = rule.title.match(/Rule\s+(\d+)/i) ||
                                           rule.title.match(new RegExp(erapex_shipping_params.i18n.shipping_rule + '\\s+(\\d+)', 'i'));
                                if (match && match[1]) {
                                    var num = parseInt(match[1]);
                                    if (num > maxNumber) maxNumber = num;
                                }
                            }
                        });
                    }
                }
            } catch (e) {}

            // Fallback: scan current page DOM
            $('.erapex-rule-name').each(function() {
                var currentName = $(this).val();
                var match = currentName.match(/Rule\s+(\d+)/i) ||
                           currentName.match(new RegExp(erapex_shipping_params.i18n.shipping_rule + '\\s+(\\d+)', 'i'));
                if (match && match[1]) {
                    var num = parseInt(match[1]);
                    if (num > maxNumber) maxNumber = num;
                }
            });

            return maxNumber + 1;
        },
        
        autoFillEmptyTitles: function() {
            var ruleCounter = 1;

            // Read max rule number from full data first
            try {
                var rulesData = $('#shipping_rules_data').val();
                if (rulesData) {
                    var data = JSON.parse(rulesData);
                    if (data.rules && Array.isArray(data.rules)) {
                        data.rules.forEach(function(rule) {
                            if (rule.title) {
                                var match = rule.title.match(/Rule\s+(\d+)/i) ||
                                           rule.title.match(new RegExp(erapex_shipping_params.i18n.shipping_rule + '\\s+(\\d+)', 'i'));
                                if (match && match[1]) {
                                    var num = parseInt(match[1]);
                                    if (num >= ruleCounter) {
                                        ruleCounter = num + 1;
                                    }
                                }
                            }
                        });
                    }
                }
            } catch (e) {}

            // Fill empty titles in current page DOM
            $('.erapex-rule-name').each(function() {
                var $input = $(this);
                var currentValue = $input.val().trim();

                if (!currentValue) {
                    $input.val(erapex_shipping_params.i18n.shipping_rule + ' ' + ruleCounter);
                    ruleCounter++;
                } else {
                    var match = currentValue.match(/Rule\s+(\d+)/i) ||
                               currentValue.match(new RegExp(erapex_shipping_params.i18n.shipping_rule + '\\s+(\\d+)', 'i'));
                    if (match && match[1]) {
                        var num = parseInt(match[1]);
                        if (num >= ruleCounter) {
                            ruleCounter = num + 1;
                        }
                    }
                }
            });
        },
        
        bindRowEvents: function($row) {
            var self = this;
            
            $row.find('.erapex-destination-select').on('change', function() {
                var $container = $row.find('.erapex-countries-container');
                
                if ($(this).val() === 'specific') {
                    if ($container.length === 0) {
                        $row.find('.erapex-destination-select').after(
                            '<div class="erapex-countries-toggle">' +
                            '<a href="#" class="erapex-toggle-countries">' + erapex_shipping_params.i18n.select_countries + '</a>' +
                            '</div>' +
                            '<div class="erapex-countries-container" style="display: none;">' +
                            '<select class="erapex-countries-select" multiple="multiple"></select>' +
                            '</div>'
                        );
                        
                        var options = '';
                        $.each(erapex_shipping_params.countries, function(code, name) {
                            options += '<option value="' + code + '">' + name + '</option>';
                        });
                        $row.find('.erapex-countries-select').html(options);
                        self.initializeSelect2();
                    }
                } else {
                    $row.find('.erapex-countries-toggle').remove();
                    $container.remove();
                }
                
                self.debouncedUpdate();
            });
            
            $row.on('click', '.erapex-toggle-countries', function(e) {
                e.preventDefault();
                var $container = $row.find('.erapex-countries-container');
                var $toggle = $(this);
                var togglePosition = $toggle.position();
                var toggleHeight = $toggle.outerHeight();
                $container.css({
                    'top': (togglePosition.top + toggleHeight + 2) + 'px'
                });
                if ($container.is(':visible')) {
                    $container.hide();
                } else {
                    $container.show();
                }
                self.debouncedUpdate();
            });
            
            $row.find('.erapex-cost-type').on('change', function() {
                var $container = $row.find('.erapex-cost-container');
                var type = $(this).val();
                
                if (type === 'flat') {
                    $container.html('<input type="number" class="erapex-rule-input erapex-flat-cost" value="0" step="0.0001" min="0" placeholder="0.00" title="' + erapex_shipping_params.i18n.flat_rate + '">');
                } else if (type === 'per_weight_unit') {
                    $container.html('<input type="number" class="erapex-rule-input erapex-cost-per-weight" value="0" step="0.0001" min="0" placeholder="0.00" title="' + erapex_shipping_params.i18n.per_unit + '">');
                } else if (type === 'base_plus_per_weight') {
                    $container.html('<div class="erapex-cost-field">' +
                                    '<input type="number" class="erapex-rule-input erapex-base-cost" value="0" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.base + '" title="' + erapex_shipping_params.i18n.base_cost_desc + '">' +
                                    '</div>' +
                                    '<div class="erapex-cost-field">' +
                                    '<input type="number" class="erapex-rule-input erapex-base-weight-units" value="0" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.for_first_units + '" title="' + erapex_shipping_params.i18n.base_units_desc + '">' +
                                    '</div>' +
                                    '<div class="erapex-cost-field">' +
                                    '<input type="number" class="erapex-rule-input erapex-additional-per-weight" value="0" step="0.0001" min="0" placeholder="' + erapex_shipping_params.i18n.add_per_unit + '" title="' + erapex_shipping_params.i18n.additional_cost_desc + '">' +
                                    '</div>');
                }
                
                $row.find('.erapex-flat-cost, .erapex-cost-per-weight, .erapex-base-cost, .erapex-base-weight-units, .erapex-additional-per-weight')
                    .on('blur', function() { ErapexShipping.Validation.validateCostInput($(this)); })
                    .on('input', function() { ErapexShipping.Validation.validateCostInputRealTime($(this)); });
                    
                self.debouncedUpdate();
            });
            
            $row.find('.erapex-rule-name, .erapex-shipping-class-select').on('input change', function() {
                self.debouncedUpdate();
            });
            
            $row.find('.erapex-flat-cost, .erapex-cost-per-weight, .erapex-base-cost, .erapex-base-weight-units, .erapex-additional-per-weight')
                .on('blur', function() { ErapexShipping.Validation.validateCostInput($(this)); })
                .on('input', function() { ErapexShipping.Validation.validateCostInputRealTime($(this)); });
                
            $row.find('.erapex-weight-from, .erapex-weight-to, .erapex-value-from, .erapex-value-to')
                .on('blur', function() { 
                    var $input = $(this);
                    
                    if ($input.hasClass('erapex-weight-from') || $input.hasClass('erapex-value-from')) {
                        ErapexShipping.Validation.validateNumberInput($input, 0, false);
                    } else if ($input.hasClass('erapex-weight-to') || $input.hasClass('erapex-value-to')) {
                        ErapexShipping.Validation.validateNumberInput($input, 0, true);
                    }
                    
                    var $weightFrom = $row.find('.erapex-weight-from');
                    var $weightTo = $row.find('.erapex-weight-to');
                    var $valueFrom = $row.find('.erapex-value-from');
                    var $valueTo = $row.find('.erapex-value-to');
                    
                    if ($input.hasClass('erapex-weight-from') || $input.hasClass('erapex-weight-to')) {
                        ErapexShipping.Validation.validateRange($weightFrom, $weightTo, true);
                    }
                    
                    if ($input.hasClass('erapex-value-from') || $input.hasClass('erapex-value-to')) {
                        ErapexShipping.Validation.validateRange($valueFrom, $valueTo, true);
                    }
                    
                    self.debouncedUpdate();
                });
        },
        
        /**
         * Update the hidden shipping_rules_data field.
         *
         * @param {boolean} replaceAll  If true, DOM rows become the complete set
         *                              (unmatched rules are removed). Used by import-replace.
         * @return {Object}
         */
        updateRulesJson: function(replaceAll) {
            var hasErrors = false;
            var fullData = { version: erapex_shipping_params.version, rules: [] };

            // When replaceAll is true, start from empty instead of existing data
            if (!replaceAll) {
                try {
                    var raw = $('#shipping_rules_data').val();
                    if (raw) {
                        var parsed = JSON.parse(raw);
                        if (parsed && Array.isArray(parsed.rules)) {
                            fullData = parsed;
                        }
                    }
                } catch (e) {}
            }

            // Build _id index
            var indexById = {};
            fullData.rules.forEach(function(rule, idx) {
                if (rule._id) {
                    indexById[rule._id] = idx;
                }
            });

            $('.erapex-rule-row').each(function() {
                var $row = $(this);
        
                var index = parseInt($row.data('index'));
                if (isNaN(index) || index < 0) return;

                // Validation (same as before)
                var $weightFrom = $row.find('.erapex-weight-from');
                var $weightTo   = $row.find('.erapex-weight-to');
                var $valueFrom  = $row.find('.erapex-value-from');
                var $valueTo    = $row.find('.erapex-value-to');

                var validWeightFrom  = ErapexShipping.Validation.validateNumberInput($weightFrom, 0, false);
                var validWeightTo    = ErapexShipping.Validation.validateNumberInput($weightTo, 0, true);
                var validWeightRange = ErapexShipping.Validation.validateRange($weightFrom, $weightTo, true);
                var validValueFrom   = ErapexShipping.Validation.validateNumberInput($valueFrom, 0, false);
                var validValueTo     = ErapexShipping.Validation.validateNumberInput($valueTo, 0, true);
                var validValueRange  = ErapexShipping.Validation.validateRange($valueFrom, $valueTo, true);

                var costType = $row.find('.erapex-cost-type').val();
                var validCost = true;
                if (costType === 'flat') {
                    validCost = ErapexShipping.Validation.validateNumberInput($row.find('.erapex-flat-cost'), 0, false);
                } else if (costType === 'per_weight_unit') {
                    validCost = ErapexShipping.Validation.validateNumberInput($row.find('.erapex-cost-per-weight'), 0, false);
                } else if (costType === 'base_plus_per_weight') {
                    validCost = ErapexShipping.Validation.validateNumberInput($row.find('.erapex-base-cost'), 0, false) &&
                                ErapexShipping.Validation.validateNumberInput($row.find('.erapex-base-weight-units'), 0, false) &&
                                ErapexShipping.Validation.validateNumberInput($row.find('.erapex-additional-per-weight'), 0, false);
                }

                if (!validWeightFrom || !validWeightTo || !validWeightRange ||
                    !validValueFrom || !validValueTo || !validValueRange || !validCost) {
                    hasErrors = true;
                    return;
                }

                var rule = {
                    title: $row.find('.erapex-rule-name').val() || '',
                    destination: $row.find('.erapex-destination-select').val(),
                    countries: $row.find('.erapex-destination-select').val() === 'specific'
                        ? ($row.find('.erapex-countries-select').val() || []) : [],
                    shipping_class: $row.find('.erapex-shipping-class-select').val() || '',
                    weight_from: parseFloat($row.find('.erapex-weight-from').val()) || 0,
                    weight_to: $row.find('.erapex-weight-to').val() || '',
                    value_from: parseFloat($row.find('.erapex-value-from').val()) || 0,
                    value_to: $row.find('.erapex-value-to').val() || '',
                    cost_type: costType,
                    flat_cost: costType === 'flat' ? (parseFloat($row.find('.erapex-flat-cost').val()) || 0) : 0,
                    cost_per_weight: costType === 'per_weight_unit' ? (parseFloat($row.find('.erapex-cost-per-weight').val()) || 0) : 0,
                    base_cost: costType === 'base_plus_per_weight' ? (parseFloat($row.find('.erapex-base-cost').val()) || 0) : 0,
                    base_weight_units: costType === 'base_plus_per_weight' ? (parseFloat($row.find('.erapex-base-weight-units').val()) || 0) : 0,
                    additional_per_weight: costType === 'base_plus_per_weight' ? (parseFloat($row.find('.erapex-additional-per-weight').val()) || 0) : 0,
                    enabled: $row.find('.erapex-rule-enabled').val()
                };

            //Read or generate _id for the row
            var $idInput = $row.find('.erapex-rule-id');
            var ruleId = $idInput.length ? $idInput.val() : '';

            // If no _id, generate one and write it back to the row
            // This prevents duplicate pushes on repeated updateRulesJson() calls.
            if (!ruleId) {
                ruleId = 'erapex_tmp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                if ($idInput.length) {
                    $idInput.val(ruleId);
                } else {
                    $row.find('.erapex-actions-container').append(
                        '<input type="hidden" class="erapex-rule-id" value="' + ruleId + '">'
                    );
                }
            }

            rule._id = ruleId;

            var $autoDisabled = $row.find('.erapex-rule-auto-disabled');
           if ($autoDisabled.length && $autoDisabled.val() === '1') {
                rule._auto_disabled = '1';
            }

            // Update by _id (now always available)
            if (indexById[ruleId] !== undefined) {
                fullData.rules[indexById[ruleId]] = rule;
            } else {
                indexById[ruleId] = fullData.rules.length;
                fullData.rules.push(rule);
            }
        });

        $('#shipping_rules_data').val(JSON.stringify(fullData));
        $(document).trigger('erapex_rules_updated');

        return { rules: fullData.rules, hasErrors: hasErrors };
    },
        
        initializeSelect2: function() {
            if ($.fn.selectWoo) {
                $('.erapex-countries-select:not(.select2-hidden-accessible)').selectWoo({
                    width: '100%',
                    placeholder: erapex_shipping_params.i18n.select_countries
                });
            }
        },
        
        fixSelect2OnMobile: function() {
            if ($(window).width() < 782) {
                $('.wc-enhanced-select').each(function() {
                    $(this).css({
                        'width': '100%',
                        'max-width': '100%',
                        'box-sizing': 'border-box',
                        'font-size': '14px'
                    });
                });
            }
        },
        
        fixInputHeights: function() {
            $('.erapex-rule-input, .erapex-rule-select').css('height', '36px');
            $('.erapex-countries-select').css('height', '80px');
        },
        
        reindexRows: function() {
       // No-op after pagination: data-index must stay as full array index.
       // Reindexing would break the mapping between DOM and fullRules.
       $(document).trigger('erapex_rules_reindexed');
      },
    };
    
    // =====================================================================
    // 2. Validation Module
    // =====================================================================
    ErapexShipping.Validation = {
        
        validateNumberInput: function($input, minValue, allowEmpty) {
            var value = $input.val().trim();
            var $field = $input.closest('.erapex-cost-field, .erapex-range-field');
            var $error = $field.find('.erapex-error-message');
            
            if (!value && allowEmpty) {
                $input.removeClass('error');
                $error.hide();
                return true;
            }
            
            var num = parseFloat(value);
            
            if (isNaN(num) || num < minValue) {
                $input.addClass('error');
                if (!$error.length) {
                    var message = erapex_shipping_params.i18n.invalid_number + minValue;
                    $field.append('<div class="erapex-error-message">' + message + '</div>');
                } else {
                    $error.show();
                }
                return false;
            }
            
            $input.removeClass('error');
            $error.hide();
            return true;
        },
        
        validateRange: function($fromInput, $toInput, allowToEmpty) {
            var fromVal = parseFloat($fromInput.val()) || 0;
            var toVal = $toInput.val().trim();
            
            $toInput.removeClass('error');
            $toInput.closest('.erapex-range-field').find('.erapex-error-message').hide();
            
            if (toVal === '' && allowToEmpty) {
                return true;
            }
            
            var toNum = parseFloat(toVal);
            
            if (toNum <= fromVal) {
                $toInput.addClass('error');
                var $field = $toInput.closest('.erapex-range-field');
                var $error = $field.find('.erapex-error-message');
                if (!$error.length) {
                    $field.append('<div class="erapex-error-message">' + 
                                 (erapex_shipping_params.i18n.max_greater_than_min || 'Maximum must be greater than minimum') + 
                                 '</div>');
                } else {
                    $error.show();
                }
                return false;
            }
            
            return true;
        },
        
        validateCostInput: function($input) {
            var $row = $input.closest('.erapex-rule-row');
            var costType = $row.find('.erapex-cost-type').val();
            
            if ($input.hasClass('erapex-flat-cost') && costType === 'flat') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-cost-per-weight') && costType === 'per_weight_unit') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-base-cost') && costType === 'base_plus_per_weight') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-base-weight-units') && costType === 'base_plus_per_weight') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-additional-per-weight') && costType === 'base_plus_per_weight') {
                this.validateNumberInput($input, 0, false);
            }
            
            ErapexShipping.Admin.updateRulesJson();
        },
        
        validateCostInputRealTime: function($input) {
            var $row = $input.closest('.erapex-rule-row');
            var costType = $row.find('.erapex-cost-type').val();
            
            if ($input.hasClass('erapex-flat-cost') && costType === 'flat') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-cost-per-weight') && costType === 'per_weight_unit') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-base-cost') && costType === 'base_plus_per_weight') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-base-weight-units') && costType === 'base_plus_per_weight') {
                this.validateNumberInput($input, 0, false);
            } else if ($input.hasClass('erapex-additional-per-weight') && costType === 'base_plus_per_weight') {
                this.validateNumberInput($input, 0, false);
            }
        }
    };
    
    // =====================================================================
    // 3. Bulk Actions (Enable/Disable/Delete only)
    // =====================================================================
    ErapexShipping.BulkActions = {
        
        initialized: false,
        
        init: function() {
            if (this.initialized) return;
            this.initialized = true;
            
            this.bindEvents();
            this.updateBulkToolbar();
            this.updateSelectedCount();
            this.updateBulkActionOptions();
        },
        
        /**
         * Update bulk action options
         */
        updateBulkActionOptions: function() {
            var $bulkSelect = $('.erapex-bulk-action-select');
            var i18n = erapex_shipping_params.i18n || {};
    
            if ($bulkSelect.length) {
                // Set basic action texts
                $bulkSelect.find('option[value="enable"]').text(i18n.enable || 'Enable');
                $bulkSelect.find('option[value="disable"]').text(i18n.disable || 'Disable');
                $bulkSelect.find('option[value="delete"]').text(i18n.delete || 'Delete');
            }
        },
        
        bindEvents: function() {
            var self = this;
            
            $(document).on('click', '.erapex-quick-select-all', function(e) {
                e.preventDefault();
                self.selectAllRules();
                return false;
            });
            
            $(document).on('click', '.erapex-deselect-all', function(e) {
                e.preventDefault();
                self.deselectAllRules();
                return false;
            });
            
            $(document).on('change', '#erapex-select-all', function() {
                var isChecked = $(this).is(':checked');
                $('.erapex-rule-checkbox').prop('checked', isChecked).trigger('change');
            });
            
            $(document).on('change', '.erapex-rule-checkbox', function() {
                var $checkbox = $(this);
                var $row = $checkbox.closest('tr');
                var isChecked = $checkbox.is(':checked');
                
                $row.css('background-color', isChecked ? '#f0f6fc' : '');
                
                self.updateBulkToolbar();
                self.updateSelectedCount();
                self.updateSelectAllCheckbox();
            });
            
            $(document).on('click', '.erapex-apply-bulk-action', function(e) {
                var $select = $('.erapex-bulk-action-select');
                var action = $select.val();
                var $selectedOption = $select.find('option:selected');
    
                if (!action) {
                    alert(erapex_shipping_params.i18n.select_bulk_action || 'Please select a bulk action.');
                    return;
                }

                // Handle import/export separately
                if (action === 'import' || action === 'export') {
                    return;
                }
    
                // Handle standard bulk actions
                var selectedRules = [];
                $('.erapex-rule-checkbox:checked').each(function() {
                    var $row = $(this).closest('tr');
                    var ruleIndex = parseInt($row.data('index'));
                    if (!isNaN(ruleIndex)) {
                        selectedRules.push(ruleIndex);
                    }
                });
    
                if (selectedRules.length === 0) {
                    alert(erapex_shipping_params.i18n.no_rules_selected || 'No rules selected.');
                    return;
                }
    
                switch(action) {
                    case 'delete':
                        self.deleteSelectedRules(selectedRules);
                        break;
                    case 'enable':
                        self.toggleSelectedRules(selectedRules, true);
                        break;
                    case 'disable':
                        self.toggleSelectedRules(selectedRules, false);
                        break;
                }
            });
            
            $(document).on('click', '.erapex-rule-status', function(e) {
                e.preventDefault();
                self.toggleRuleStatus($(this));
            });
            
            $(document).on('click', '.erapex-remove-rule', function(e) {
                e.preventDefault();
                var $row = $(this).closest('tr');
                var ruleName = $row.find('.erapex-rule-name').val() || erapex_shipping_params.i18n.this_rule;
                var ruleId = $row.find('.erapex-rule-id').val();

                var confirmMessage = erapex_shipping_params.i18n.confirm_delete_rule;
                if (confirmMessage && confirmMessage.indexOf('%s') !== -1) {
                    confirmMessage = confirmMessage.replace('%s', ruleName);
                } else {
                    confirmMessage = 'Are you sure you want to delete "' + ruleName + '"?';
                }

                if (confirm(confirmMessage)) {
                    var fullData = JSON.parse($('#shipping_rules_data').val() || '{"rules":[]}');
                    var fullRules = fullData.rules || [];

                    // Remove by _id
                    if (ruleId) {
                        fullRules = fullRules.filter(function(rule) {
                            return rule._id !== ruleId;
                        });
                    }

                    fullData.rules = fullRules;
                    $('#shipping_rules_data').val(JSON.stringify(fullData));

                    var newTotal = fullRules.length;
                    $('#erapex-total-rules').val(newTotal);

                    if (ErapexShipping.Pagination) {
                        ErapexShipping.Pagination.totalRules = newTotal;
                        ErapexShipping.Pagination.totalPages = Math.ceil(newTotal / ErapexShipping.Pagination.perPage) || 1;
                        ErapexShipping.Pagination.updatePaginationInfo();
                        ErapexShipping.Pagination.renderPaginationLinks();
                    }

                    $row.remove();
                    //Do NOT call reindexRows()

                    if ($('.erapex-rule-row').length === 0 && ErapexShipping.Admin) {
                        ErapexShipping.Admin.showNoRulesMessage();
                    }
                }
            });
        },
        
        selectAllRules: function() {
            $('.erapex-rule-checkbox').each(function() {
                $(this).prop('checked', true);
                $(this).closest('tr').css('background-color', '#f0f6fc');
            });
            
            $('#erapex-select-all')
                .prop('checked', true)
                .prop('indeterminate', false);
            
            this.updateBulkToolbar();
            this.updateSelectedCount();
        },
        
        deselectAllRules: function() {
            $('.erapex-rule-checkbox').each(function() {
                $(this).prop('checked', false);
                $(this).closest('tr').css('background-color', '');
            });
            
            $('#erapex-select-all')
                .prop('checked', false)
                .prop('indeterminate', false);
            
            this.updateBulkToolbar();
            this.updateSelectedCount();
        },
        
        updateBulkToolbar: function() {
            var selectedCount = $('.erapex-rule-checkbox:checked').length;
            var $bulkActions = $('.erapex-bulk-actions');
            var $applyButton = $('.erapex-apply-bulk-action');
            var $actionSelect = $('.erapex-bulk-action-select');
            
            if (selectedCount > 0) {
                $bulkActions.addClass('active');
                $applyButton.prop('disabled', false);
                $actionSelect.prop('disabled', false);
            } else {
                $bulkActions.removeClass('active');
                $applyButton.prop('disabled', true);
                $actionSelect.prop('disabled', true).val('');
            }
        },
        
        updateSelectAllCheckbox: function() {
            var total = $('.erapex-rule-checkbox').length;
            var checked = $('.erapex-rule-checkbox:checked').length;
            var $selectAll = $('#erapex-select-all');
            
            if (checked === 0) {
                $selectAll.prop('checked', false).prop('indeterminate', false);
            } else if (checked === total) {
                $selectAll.prop('checked', true).prop('indeterminate', false);
            } else {
                $selectAll.prop('checked', false).prop('indeterminate', true);
            }
        },
        
        updateSelectedCount: function() {
            var selectedCount = $('.erapex-rule-checkbox:checked').length;
            var $selectedCount = $('.erapex-selected-count');
            
            if (selectedCount === 0) {
                $selectedCount.html('<span>' + (erapex_shipping_params.i18n.select_rules_hint || 'Select rules to enable bulk actions') + '</span>');
            } else if (selectedCount === 1) {
                $selectedCount.text(erapex_shipping_params.i18n.one_rule_selected || '1 rule selected');
            } else {
                $selectedCount.text((erapex_shipping_params.i18n.multiple_rules_selected || '%d rules selected').replace('%d', selectedCount));
            }
        },
        
        deleteSelectedRules: function(ruleIndexes) {
            if (!confirm(erapex_shipping_params.i18n.confirm_delete_selected)) return;

            var fullData = JSON.parse($('#shipping_rules_data').val() || '{"rules":[]}');
            var fullRules = fullData.rules || [];

            // Collect _ids of rows to delete (read from row's own hidden field)
            var idsToDelete = [];
            ruleIndexes.forEach(function(index) {
                var $row = $('.erapex-rule-row[data-index="' + index + '"]');
                var $idInput = $row.find('.erapex-rule-id');
                if ($idInput.length && $idInput.val()) {
                    idsToDelete.push($idInput.val());
                }
            });

            // Remove from fullRules by _id, not by index
            fullRules = fullRules.filter(function(rule) {
                return !rule._id || idsToDelete.indexOf(rule._id) === -1;
            });

            fullData.rules = fullRules;
            $('#shipping_rules_data').val(JSON.stringify(fullData));

            // Remove DOM rows
            ruleIndexes.forEach(function(index) {
                $('.erapex-rule-row[data-index="' + index + '"]').remove();
            });

            // Do NOT call reindexRows() — keep original data-index values
            // Reindexing would break the mapping between DOM index and fullRules index.

            var totalRules = fullRules.length;
            $('#erapex-total-rules').val(totalRules);

            if (ErapexShipping.Pagination) {
                ErapexShipping.Pagination.totalRules = totalRules;
                ErapexShipping.Pagination.totalPages = Math.ceil(totalRules / ErapexShipping.Pagination.perPage) || 1;
                ErapexShipping.Pagination.updatePaginationInfo();
                ErapexShipping.Pagination.renderPaginationLinks();
            }

            this.clearSelection();

            if ($('.erapex-rule-row').length === 0) {
                ErapexShipping.Admin.showNoRulesMessage();
            }
        },
        
        // Bulk enable/disable
        toggleSelectedRules: function(ruleIndexes, enable) {
            var self = this;

            ruleIndexes.forEach(function(index) {
                var $row = $('.erapex-rule-row[data-index="' + index + '"]');
                var $status = $row.find('.erapex-rule-status');
                var $icon = $status.find('.dashicons');
                var $enabledInput = $row.find('.erapex-rule-enabled');
                var $autoDisabledInput = $row.find('.erapex-rule-auto-disabled');

                var wasAutoDisabled = $status.hasClass('auto-disabled') || 
                              ($autoDisabledInput.length && $autoDisabledInput.val() === '1');

                if (enable) {
                    if ($status.hasClass('auto-disabled')) {
                        $status.removeClass('auto-disabled');
                        if ($autoDisabledInput.length) {
                            $autoDisabledInput.val('0');
                        }
                    }

                    $status.removeClass('disabled').addClass('enabled')
                          .attr('title', erapex_shipping_params.i18n.enabled || 'Enabled')
                          .data('enabled', '1');
                    $icon.removeClass('dashicons-lock').addClass('dashicons-unlock');
                    $enabledInput.val('1');

                    $status.data('was-auto-disabled', wasAutoDisabled);
                } else {
                    var shouldRestoreAuto = wasAutoDisabled || 
                                            $status.data('was-auto-disabled') === true;
        
                    if (shouldRestoreAuto) {
                        $status.addClass('auto-disabled');
                        if ($autoDisabledInput.length) {
                            $autoDisabledInput.val('1');
                        }
                        $status.attr('title', erapex_shipping_params.i18n.auto_disabled_title || 'Auto-disabled (conflict)');
                        $status.removeClass('enabled').addClass('disabled')
                              .data('enabled', '0');
                        $icon.removeClass('dashicons-unlock').addClass('dashicons-lock');
                        $enabledInput.val('0');
                        $status.removeData('was-auto-disabled');
                    } else {
                        $status.removeClass('enabled').addClass('disabled')
                              .attr('title', erapex_shipping_params.i18n.disabled || 'Disabled')
                              .data('enabled', '0');
                        $icon.removeClass('dashicons-unlock').addClass('dashicons-lock');
                        $enabledInput.val('0');
                    }
                }
            });

            if (ErapexShipping.Admin) {
                ErapexShipping.Admin.updateRulesJson();
            }
        },
        
        // Manually enable/disable
        toggleRuleStatus: function($status) {
            var isEnabled = $status.data('enabled') === '1';
            var newStatus = !isEnabled;
            var $row = $status.closest('tr');
            var $hiddenInput = $row.find('.erapex-rule-enabled');
            var $autoDisabledInput = $row.find('.erapex-rule-auto-disabled');

            var wasAutoDisabled = $status.hasClass('auto-disabled') || 
                          ($autoDisabledInput.length && $autoDisabledInput.val() === '1');

            if ((isEnabled && newStatus) || (!isEnabled && !newStatus)) {
                return;
            }

            if (newStatus) {
                if ($status.hasClass('auto-disabled')) {
                    $status.removeClass('auto-disabled');
                }
                if ($autoDisabledInput.length) {
                    $autoDisabledInput.val('0');
                }
        
                if (wasAutoDisabled) {
                    $status.data('was-auto-disabled', true);
                }

                $status.removeClass('disabled').addClass('enabled')
                      .attr('title', erapex_shipping_params.i18n.enabled || 'Enabled')
                      .data('enabled', '1')
                      .find('.dashicons').removeClass('dashicons-lock').addClass('dashicons-unlock');
                $hiddenInput.val('1');
            } else {
                var shouldRestoreAuto = wasAutoDisabled || 
                                $status.data('was-auto-disabled') === true;
        
                if (shouldRestoreAuto) {
                    $status.addClass('auto-disabled');
                    if ($autoDisabledInput.length) {
                        $autoDisabledInput.val('1');
                    }
                    $status.attr('title', erapex_shipping_params.i18n.auto_disabled_title || 'Auto-disabled (conflict)');
                    $status.removeData('was-auto-disabled');
                } else {
                    $status.attr('title', erapex_shipping_params.i18n.disabled || 'Disabled');
                }

                $status.removeClass('enabled').addClass('disabled')
                      .data('enabled', '0')
                      .find('.dashicons').removeClass('dashicons-unlock').addClass('dashicons-lock');
                $hiddenInput.val('0');
            }

            $status.css('transform', 'scale(1.1)');
            setTimeout(function() {
                $status.css('transform', 'scale(1)');
            }, 200);

            $hiddenInput.trigger('change');

            if (ErapexShipping.Admin) {
                ErapexShipping.Admin.updateRulesJson();
            }
        },

        getRuleDataFromRow: function($row) {
            return {
                title: $row.find('.erapex-rule-name').val() || '',
                destination: $row.find('.erapex-destination-select').val(),
                countries: $row.find('.erapex-destination-select').val() === 'specific' ? 
                          ($row.find('.erapex-countries-select').val() || []) : [],
                shipping_class: $row.find('.erapex-shipping-class-select').val() || '',
                weight_from: parseFloat($row.find('.erapex-weight-from').val()) || 0,
                weight_to: $row.find('.erapex-weight-to').val() || '',
                value_from: parseFloat($row.find('.erapex-value-from').val()) || 0,
                value_to: $row.find('.erapex-value-to').val() || '',
                cost_type: $row.find('.erapex-cost-type').val(),
                flat_cost: $row.find('.erapex-cost-type').val() === 'flat' ? 
                          parseFloat($row.find('.erapex-flat-cost').val()) || 0 : 0,
                cost_per_weight: $row.find('.erapex-cost-type').val() === 'per_weight_unit' ? 
                              parseFloat($row.find('.erapex-cost-per-weight').val()) || 0 : 0,
                base_cost: $row.find('.erapex-cost-type').val() === 'base_plus_per_weight' ? 
                         parseFloat($row.find('.erapex-base-cost').val()) || 0 : 0,
                base_weight_units: $row.find('.erapex-cost-type').val() === 'base_plus_per_weight' ? 
                                parseFloat($row.find('.erapex-base-weight-units').val()) || 0 : 0,
                additional_per_weight: $row.find('.erapex-cost-type').val() === 'base_plus_per_weight' ? 
                                    parseFloat($row.find('.erapex-additional-per-weight').val()) || 0 : 0,
                enabled: $row.find('.erapex-rule-enabled').val()
            };
        },
        
        reindexRows: function() {
            $('.erapex-rule-row').each(function(index) {
                $(this).attr('data-index', index);
                $(this).find('.erapex-rule-checkbox').val(index);
                $(this).find('.erapex-rule-name').trigger('change');
            });
        },
        
        clearSelection: function() {
            $('.erapex-rule-checkbox').prop('checked', false);
            $('#erapex-select-all')
                .prop('checked', false)
                .prop('indeterminate', false);
            
            $('.erapex-rule-row').css('background-color', '');
            
            this.updateBulkToolbar();
            this.updateSelectedCount();
        }
    };
    
    // =====================================================================
    // 4. ROI Calculator (Settings Page)
    // =====================================================================

    (function($) {
        'use strict';
    
        $(document).ready(function() {
            var $roiInput = $('#roi-sites');
        
            if ($roiInput.length) {
                $roiInput.on('input', function() {
                    var sites = parseInt($(this).val()) || 1;
                    var proTotal = sites * 79;
                    var savings = proTotal - 199;
                
                    $('#roi-pro-total').text('$' + proTotal);
                    $('#roi-savings').text(savings > 0 ? '$' + savings : '—');
                });
            }
        });
    
    })(jQuery);
    
    /**
     * Pagination module for rules table.
     *
     * Only controls DOM rendering. Data is always full in #shipping_rules_data.
     */
    ErapexShipping.Pagination = {
        currentPage: 1,
        perPage: 10,
        totalRules: 0,
        totalPages: 0,
        initialized: false,
        loading: false,

        init: function() {
            if (this.initialized) return;
            this.initialized = true;

            this.totalRules  = parseInt($('#erapex-total-rules').val()) || 0;
            this.perPage     = parseInt($('#erapex-per-page').val()) || 10;
            this.currentPage = parseInt($('#erapex-current-page').val()) || 1;
            this.totalPages  = Math.ceil(this.totalRules / this.perPage) || 1;

            this.bindEvents();
            this.updatePaginationInfo();
            this.updatePaginationVisibility();
        },

    bindEvents: function() {
        var self = this;

        // Page link clicks
        $(document).on('click', '.erapex-page-link', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var page = parseInt($(this).data('page'));
            if (!page || page === self.currentPage || self.loading) return;
            self.goToPage(page);
        });

        // Per page change - always reload page 1
        $(document).on('change', '.erapex-per-page-select', function() {
            var $select = $(this);
            var perPage = parseInt($select.val());
            if (!perPage || self.loading) return;
            if (perPage === self.perPage) return;

            // Confirm before discarding unsaved changes
            if (!self.confirmNavigation()) {
            $select.val(self.perPage); // restore previous selection
                return;
            }

            self.perPage = perPage;

            // Update URL immediately
            var url = new URL(window.location.href);
            url.searchParams.set('erapex_page', 1);
            url.searchParams.set('erapex_per_page', perPage);
            window.history.pushState({}, '', url);

            $('#erapex-per-page').val(perPage);
            self.currentPage = 1;
            self.loadPage(1);
        });
    },
    
    /**
     * Check if the current data differs from the last saved snapshot.
     *
     * @return {boolean}
     */
    hasUnsavedChanges: function() {
        var current = $('#shipping_rules_data').val() || '';
        var saved   = $('#erapex-saved-rules-data').val() || '';
        return current !== saved;
    },

    /**
     * Ask the user to confirm before discarding unsaved changes.
     *
     * @return {boolean} True if navigation should proceed.
     */
    confirmNavigation: function() {
        if (!this.hasUnsavedChanges()) {
            return true;
        }
        return confirm(
            erapex_shipping_params.i18n.unsaved_changes_warning ||
            'You have unsaved changes. Switching pages will discard them. Continue?'
        );
    },

    goToPage: function(page, force) {
        if (page < 1 || page > this.totalPages) return;
        if (!force && page === this.currentPage) return;
        if (this.loading) return;

        // Confirm before discarding unsaved changes
        if (!this.confirmNavigation()) {
            return;
        }

        this.currentPage = page;

        var url = new URL(window.location.href);
        url.searchParams.set('erapex_page', page);
        url.searchParams.set('erapex_per_page', this.perPage);
        window.history.pushState({}, '', url);

        $('#erapex-current-page').val(page);
        $('#erapex-per-page').val(this.perPage);

        this.loadPage(page);
    },

    loadPage: function(page) {
        if (this.loading) return;
        this.loading = true;

        var self = this;
        var instanceId = $('#erapex-instance-id').val() || 0;

        // Show loading state with icon + text
        $('#erapex-rules-body').html(
            '<tr><td colspan="8" style="text-align:center;padding:40px;">' +
            '<div class="erapex-pagination-loading">' +
            '<span class="spinner is-active"></span>' +
            '<span class="erapex-pagination-loading-text">' +
            (erapex_shipping_params.i18n.loading_rules || 'Loading rules... please wait.') +
            '</span>' +
            '</div>' +
            '</td></tr>'
        );

        $.ajax({
            url: erapex_shipping_params.ajax_url,
            type: 'POST',
            data: {
                action: 'erapex_shipping_load_rules_page',
                nonce: erapex_shipping_params.nonce,
                instance_id: instanceId,
                page: page,
                per_page: this.perPage
            },
            timeout: 30000,
            success: function(response) {
                self.loading = false;
                if (response.success) {
                    // Reset full data and snapshot from server
                    // This discards any unsaved changes and prevents "ghost edits"
                    if (response.data.full_rules_data) {
                        $('#shipping_rules_data').val(response.data.full_rules_data);
                        $('#erapex-saved-rules-data').val(response.data.full_rules_data);
                    }
    
                    $('#erapex-rules-body').html(response.data.html);
                    self.totalRules  = response.data.total_rules;
                    self.totalPages  = response.data.total_pages;
                    self.currentPage = response.data.current_page;

                    $('#erapex-total-rules').val(self.totalRules);
                    $('#erapex-current-page').val(self.currentPage);
                    $('#erapex-per-page').val(self.perPage);

                    self.updatePaginationInfo();
                    self.renderPaginationLinks();
                    self.updatePaginationVisibility();

                    if (ErapexShipping.Admin) {
                        ErapexShipping.Admin.initializeExistingRows();
                    }
                    if (ErapexShipping.BulkActions) {
                        ErapexShipping.BulkActions.updateSelectedCount();
                        ErapexShipping.BulkActions.updateBulkToolbar();
                    }
                }
            },
            error: function(xhr, status, error) {
                self.loading = false;
                $('#erapex-rules-body').html(
                    '<tr><td colspan="8" style="text-align:center;padding:40px;color:#dc3232;">' +
                    'Failed to load page. Please refresh.' +
                    '</td></tr>'
                );
            }
        });
    },

    updatePaginationInfo: function() {
        var $info = $('.erapex-pagination-info');
        if (!$info.length) return;

        if (this.totalRules > this.perPage) {
            var start = (this.currentPage - 1) * this.perPage + 1;
            var end   = Math.min(this.currentPage * this.perPage, this.totalRules);
            $info.text(start + '–' + end + ' of ' + this.totalRules);
        } else {
            $info.text('Total: ' + this.totalRules + ' rules');
        }
    },

    renderPaginationLinks: function() {
        var $container = $('.erapex-pagination-links');
        if (!$container.length) return;

        if (this.totalPages <= 1) {
            $container.empty();
            return;
        }

        var html = '';
        var current = this.currentPage;
        var total = this.totalPages;
        var startPage = Math.max(1, current - 2);
        var endPage = Math.min(total, current + 2);

        if (current > 1) {
            html += '<a href="#" class="erapex-page-link" data-page="' + (current - 1) + '">&lsaquo;</a>';
        }
        if (startPage > 1) {
            html += '<a href="#" class="erapex-page-link" data-page="1">1</a>';
            if (startPage > 2) html += '<span class="erapex-pagination-ellipsis">&hellip;</span>';
        }
        for (var i = startPage; i <= endPage; i++) {
            html += '<a href="#" class="erapex-page-link' + (i === current ? ' current' : '') + '" data-page="' + i + '">' + i + '</a>';
        }
        if (endPage < total) {
            if (endPage < total - 1) html += '<span class="erapex-pagination-ellipsis">&hellip;</span>';
            html += '<a href="#" class="erapex-page-link" data-page="' + total + '">' + total + '</a>';
        }
        if (current < total) {
            html += '<a href="#" class="erapex-page-link" data-page="' + (current + 1) + '">&rsaquo;</a>';
        }

        $container.html(html);
    },

    updatePaginationVisibility: function() {
        $('.erapex-pagination-wrapper').show();
    }
};
    
    // Initialize on document ready
    $(document).ready(function() {
        setTimeout(function() {
            if (ErapexShipping.Admin) ErapexShipping.Admin.init();
            if (ErapexShipping.BulkActions) ErapexShipping.BulkActions.init();
            if (ErapexShipping.Pagination) ErapexShipping.Pagination.init();
        }, 200);
    });
    
    // Notice dismissal
    $(document).ready(function() {
        $(document).on('click', '.erapex-shipping-notice .notice-dismiss', function() {
            var $notice = $(this).closest('.erapex-shipping-notice');
            var noticeId = $notice.data('notice');
            
            if (noticeId) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'erapex_dismiss_notice',
                        nonce: erapex_shipping_params.nonce,
                        notice_id: noticeId
                    }
                });
            }
        });
        
        $(document).on('click', '.erapex-pro-marketing .notice-dismiss', function() {
            var $marketing = $(this).closest('.erapex-pro-marketing');
            var noticeId = $marketing.data('notice');
            
            if (noticeId) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'erapex_dismiss_notice',
                        nonce: erapex_shipping_params.nonce,
                        notice_id: noticeId
                    }
                });
                
                $marketing.fadeOut(300, function() {
                    $(this).remove();
                });
            }
        });
    });
    
    // Force correct order for bulk action dropdown
    (function() {
        if (window.erapexOrderFixApplied) return;
        window.erapexOrderFixApplied = true;
        
        var CORRECT_ORDER = ['enable', 'disable', 'delete'];
        var fixAttempts = 0;
        var MAX_ATTEMPTS = 3;
        
        function forceCorrectOrder() {
            var select = document.querySelector('.erapex-bulk-action-select');
            if (!select) return false;
    
            var currentOrder = [];
            for (var i = 1; i < select.options.length; i++) {
                currentOrder.push(select.options[i].value);
            }
    
            // Check if the known options are already in correct order
            // Only check the known options, ignore extra ones
            var knownOrder = [];
            for (var i = 0; i < CORRECT_ORDER.length; i++) {
                if (currentOrder.indexOf(CORRECT_ORDER[i]) !== -1) {
                    knownOrder.push(CORRECT_ORDER[i]);
                }
            }
    
            if (JSON.stringify(knownOrder) === JSON.stringify(CORRECT_ORDER)) {
                if (window.erapexOrderFixInterval) {
                    clearInterval(window.erapexOrderFixInterval);
                    window.erapexOrderFixInterval = null;
                }
                return true;
            }
    
            var currentValue = select.value;
            var optionTexts = {};
            var extraOptions = [];
    
            for (var i = 1; i < select.options.length; i++) {
                var val = select.options[i].value;
                var text = select.options[i].text;
                if (CORRECT_ORDER.indexOf(val) !== -1) {
                    optionTexts[val] = text;
                } else {
                    extraOptions.push({ value: val, text: text });
                }
            }
    
            var firstOption = select.options[0].cloneNode(true);
    
            while (select.options.length > 0) {
                select.remove(0);
            }
    
            select.appendChild(firstOption);
    
            // Add known options in correct order
            CORRECT_ORDER.forEach(function(value) {
                var text = optionTexts[value] || value.charAt(0).toUpperCase() + value.slice(1);
                var option = new Option(text, value);
                select.appendChild(option);
            });
    
            // Add extra options
            extraOptions.forEach(function(opt) {
                var option = new Option(opt.text, opt.value);
                select.appendChild(option);
            });
    
            if (currentValue) {
                select.value = currentValue;
            }
    
            return true;
        }
        
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList') {
                    var select = document.querySelector('.erapex-bulk-action-select');
                    if (select && select.options.length > 1) {
                        forceCorrectOrder();
                    }
                }
            });
        });
        
        function startObserver() {
            var select = document.querySelector('.erapex-bulk-action-select');
            if (select) {
                observer.observe(select, { childList: true, subtree: true });
                forceCorrectOrder();
            } else {
                setTimeout(startObserver, 100);
            }
        }
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startObserver);
        } else {
            startObserver();
        }
        
        window.erapexOrderFixInterval = setInterval(function() {
            fixAttempts++;
            var select = document.querySelector('.erapex-bulk-action-select');
            if (select && select.options.length > 1) {
                var success = forceCorrectOrder();
                if (success || fixAttempts >= MAX_ATTEMPTS) {
                    clearInterval(window.erapexOrderFixInterval);
                    window.erapexOrderFixInterval = null;
                }
            }
        }, 500);
    })();
    
    /**
     * Data consent
     */
    (function($) {
        'use strict';

        $(document).ready(function() {
            var $checkbox = $('input[name="erapex_usage_enabled"]');
            var $saved = $('#erapex-usage-saved');
            var $button = $('#erapex-save-usage');

            if (!$checkbox.length) {
                return;
            }

            var i18n = erapex_shipping_params.i18n || {};
            var saveText = i18n.save || 'Save';
            var savingText = i18n.saving || 'Saving...';

            /**
             * Save preference via AJAX
             */
            function savePreference(enabled, showFeedback) {
                var value = enabled ? 1 : 0;

                if (showFeedback && $button.length) {
                    $button.prop('disabled', true);
                    $button.text(savingText);
                    $button.addClass('erapex-saving');
                }

                $.post(erapex_shipping_params.ajax_url, {
                    action: 'erapex_save_usage',
                    nonce: erapex_shipping_params.nonce,
                    enabled: value
                }, function(response) {
                    if (showFeedback && $button.length) {
                        $button.prop('disabled', false);
                        $button.text(saveText);
                        $button.removeClass('erapex-saving');
                    }

                    if (response.success && showFeedback) {
                        $saved.fadeIn(200);
                        setTimeout(function() {
                            $saved.fadeOut(200);
                        }, 2000);
                    }
                }).fail(function() {
                    if (showFeedback && $button.length) {
                        $button.prop('disabled', false);
                        $button.text(saveText);
                        $button.removeClass('erapex-saving');
                    }
                });
            }

            if ($checkbox.is(':checked')) {
                setTimeout(function() {
                    savePreference(true, false);
                }, 500);
            }

            if ($button.length) {
                $button.on('click', function() {
                    var enabled = $checkbox.is(':checked');
                    savePreference(enabled, true);
                });
            }
        });

    })(jQuery);

})(jQuery);