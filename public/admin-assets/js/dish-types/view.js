var DishType = (function () {
    var rows_selected = [];
    var data_table = null;
    var searchTimer = null;

    function getCsrfToken() {
        return $('meta[name="csrf-token"]').attr('content') || '';
    }

    function updateBulkUI() {
        var count = rows_selected.length;
        var hasSelection = count > 0;
        $('.change-status').prop('disabled', !hasSelection);
        $('.dt-delete').prop('disabled', !hasSelection);

        var $tag = $('#selectedCountTag');
        if (hasSelection) {
            $tag.text(count + ' selected').show();
        } else {
            $tag.hide();
        }
    }

    function updateStats(stats) {
        if (!stats) {
            return;
        }
        if (stats.total !== undefined) {
            $('#metricTotal').text(stats.total);
        }
        if (stats.published !== undefined) {
            $('#metricPublished').text(stats.published);
        }
        if (stats.hidden !== undefined) {
            $('#metricHidden').text(stats.hidden);
        }
    }

    function notifyError(message) {
        if (typeof App !== 'undefined' && App.showNotification) {
            App.showNotification({
                _status: false,
                _message: message || 'Something went wrong. Please try again.',
                _type: 'error'
            });
        }
    }

    function confirmDelete(ids, $dataTable) {
        if (!ids.length) {
            return;
        }

        iziToast.question({
            timeout: 20000,
            close: false,
            overlay: true,
            displayMode: 'once',
            color: 'yellow',
            id: 'dish-type-delete-confirm',
            zindex: 99999,
            title: 'Confirm Delete',
            message: 'Are you sure you want to delete ' + (ids.length === 1 ? 'this dish type' : ids.length + ' dish types') + '?',
            position: 'center',
            progressBar: false,
            buttons: [
                [
                    '<button><b>YES</b></button>',
                    function (instance, toast) {
                        $.ajax({
                            type: 'DELETE',
                            url: $dataTable.data('destroy-url'),
                            headers: { 'X-CSRF-TOKEN': getCsrfToken() },
                            data: { ids: ids },
                            beforeSend: function () {
                                $('.dt-delete, .change-status').prop('disabled', true);
                            },
                            success: function (response) {
                                App.showNotification(response);
                                rows_selected = [];
                                updateBulkUI();
                                data_table.ajax.reload(null, false);
                            },
                            error: function () {
                                notifyError('Unable to delete dish type(s). Please try again.');
                                updateBulkUI();
                            }
                        });
                        instance.hide({ transitionOut: 'fadeOut' }, toast, 'button');
                    },
                    true
                ],
                [
                    '<button>NO</button>',
                    function (instance, toast) {
                        instance.hide({ transitionOut: 'fadeOut' }, toast, 'button');
                    }
                ]
            ]
        });
    }

    function toggleStatusRequest(ids, $dataTable) {
        if (!ids.length) {
            return;
        }

        $.ajax({
            type: 'POST',
            url: $dataTable.data('change-status-url'),
            headers: { 'X-CSRF-TOKEN': getCsrfToken() },
            data: { ids: ids },
            beforeSend: function () {
                $('.change-status, .dt-delete').prop('disabled', true);
            },
            success: function (response) {
                App.showNotification(response);
                rows_selected = [];
                updateBulkUI();
                data_table.ajax.reload(null, false);
            },
            error: function () {
                notifyError('Unable to change status. Please try again.');
                updateBulkUI();
            }
        });
    }

    return {
        init: function () {
            DishType.getDishTypes();
            DishType.bindBulkActions();
            DishType.bindRowActions();
            DishType.bindFilters();
        },

        updateDataTableSelectAllCtrl: function (table) {
            var $table = $(table.table().node());
            var $chkboxAll = $table.find('tbody input.child-chk');
            var $chkboxChecked = $table.find('tbody input.child-chk:checked');
            var chkboxSelectAll = $table.find('thead input[name="select_all"]').get(0);

            if (!chkboxSelectAll) {
                return;
            }

            if ($chkboxChecked.length === 0) {
                chkboxSelectAll.checked = false;
                if ('indeterminate' in chkboxSelectAll) {
                    chkboxSelectAll.indeterminate = false;
                }
            } else if ($chkboxChecked.length === $chkboxAll.length) {
                chkboxSelectAll.checked = true;
                if ('indeterminate' in chkboxSelectAll) {
                    chkboxSelectAll.indeterminate = false;
                }
            } else {
                chkboxSelectAll.checked = true;
                if ('indeterminate' in chkboxSelectAll) {
                    chkboxSelectAll.indeterminate = true;
                }
            }
        },

        getDishTypes: function () {
            var $dataTable = $('#dataTable');

            data_table = $dataTable.DataTable({
                headerCallback: function (thead) {
                    var cell = thead.getElementsByTagName('th')[0];
                    if (cell) {
                        cell.innerHTML =
                            '<label class="new-control new-checkbox checkbox-outline-primary m-auto">' +
                            '<input type="checkbox" name="select_all" class="new-control-input chk-parent" id="dish-type-select-all">' +
                            '<span class="new-control-indicator"></span><span style="visibility:hidden">c</span>' +
                            '</label>';
                    }
                },
                columnDefs: [
                    {
                        targets: 0,
                        width: '44px',
                        orderable: false,
                        searchable: false,
                        render: function (data, type, row) {
                            var id = row.id;
                            return '<label class="new-control new-checkbox checkbox-outline-primary m-auto">' +
                                '<input type="checkbox" class="new-control-input child-chk" id="dish-type-chk-' + id + '" value="' + id + '">' +
                                '<span class="new-control-indicator"></span><span style="visibility:hidden">c</span>' +
                                '</label>';
                        }
                    },
                    { targets: 5, orderable: false, searchable: false, className: 'text-end' }
                ],
                oLanguage: {
                    oPaginate: {
                        sPrevious: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                        sNext: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                    },
                    sInfo: 'Showing _START_ to _END_ of _TOTAL_ dish types',
                    sInfoEmpty: 'Showing 0 dish types'
                },
                processing: true,
                serverSide: true,
                order: [[3, 'asc']],
                lengthMenu: [[20, 50, 100], [20, 50, 100]],
                pageLength: 20,
                dom: '<"dish-table-scroll"rt><"dish-dt-footer"ip>',
                ajax: {
                    url: $dataTable.data('url'),
                    data: function (d) {
                        d.status = $('#filterStatus').val() || 'all';
                    },
                    dataSrc: function (json) {
                        if (json && json.stats) {
                            updateStats(json.stats);
                        }
                        return (json && json.aaData) ? json.aaData : [];
                    },
                    error: function () {
                        notifyError('Failed to load dish types.');
                    }
                },
                columns: [
                    { data: null, name: 'checkbox', searchable: false, sortable: false },
                    { data: 'name', name: 'name' },
                    { data: 'visibility', name: 'visibility', searchable: false, sortable: true },
                    { data: 'order', name: 'order', width: '100px' },
                    { data: 'status', name: 'status', width: '120px' },
                    { data: 'action', name: 'action', searchable: false, sortable: false, width: '170px', className: 'text-end' }
                ],
                rowCallback: function (row, data) {
                    var rowId = parseInt(data.id, 10);
                    if ($.inArray(rowId, rows_selected) !== -1) {
                        $(row).find('input.child-chk').prop('checked', true);
                        $(row).addClass('selected');
                    }
                }
            });

            // Row checkbox toggle
            $dataTable.find('tbody').on('click', 'input.child-chk', function (e) {
                var $row = $(this).closest('tr');
                var data = data_table.row($row).data();
                if (!data) {
                    return;
                }
                var rowId = parseInt(data.id, 10);
                var index = $.inArray(rowId, rows_selected);

                if (this.checked && index === -1) {
                    rows_selected.push(rowId);
                    $row.addClass('selected');
                } else if (!this.checked && index !== -1) {
                    rows_selected.splice(index, 1);
                    $row.removeClass('selected');
                }

                updateBulkUI();
                DishType.updateDataTableSelectAllCtrl(data_table);
                e.stopPropagation();
            });

            // Select all toggle
            $dataTable.on('click', 'thead input[name="select_all"]', function (e) {
                var checked = this.checked;
                $dataTable.find('tbody input.child-chk').each(function () {
                    if (this.checked !== checked) {
                        $(this).prop('checked', checked);
                        var $row = $(this).closest('tr');
                        var data = data_table.row($row).data();
                        if (!data) {
                            return;
                        }
                        var rowId = parseInt(data.id, 10);
                        var index = $.inArray(rowId, rows_selected);
                        if (checked && index === -1) {
                            rows_selected.push(rowId);
                            $row.addClass('selected');
                        } else if (!checked && index !== -1) {
                            rows_selected.splice(index, 1);
                            $row.removeClass('selected');
                        }
                    }
                });
                updateBulkUI();
                e.stopPropagation();
            });

            // On table draw
            data_table.on('draw', function () {
                DishType.updateDataTableSelectAllCtrl(data_table);
                updateBulkUI();

                if (typeof Components !== 'undefined' && Components.additionalValidationMethods) {
                    Components.additionalValidationMethods();
                }

                var info = data_table.page.info();
                $('#tableDishCount').text(info.recordsDisplay);

                if (info.recordsDisplay === 0) {
                    $('#dishEmptyState').show();
                    $('.dish-table-scroll, .dish-dt-footer').hide();
                } else {
                    $('#dishEmptyState').hide();
                    $('.dish-table-scroll, .dish-dt-footer').show();
                }
            });
        },

        bindFilters: function () {
            $('#customSearchInput').on('keyup input', function () {
                var value = this.value;
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    data_table.search(value).draw();
                }, 250);
            });

            $('#filterStatus').on('change', function () {
                rows_selected = [];
                updateBulkUI();
                data_table.ajax.reload();
            });

            $('#customPageLength').on('change', function () {
                data_table.page.len(parseInt(this.value, 10)).draw();
            });

            $('#resetFiltersBtn').on('click', function () {
                $('#customSearchInput').val('');
                $('#filterStatus').val('all');
                $('#customPageLength').val('20');
                rows_selected = [];
                updateBulkUI();
                data_table.page.len(20).search('').draw();
            });
        },

        bindBulkActions: function () {
            var $container = $('.data-table-container');
            var $dataTable = $('#dataTable');

            // Toggle Status (bulk)
            $container.on('click', '.change-status', function () {
                toggleStatusRequest(rows_selected.slice(), $dataTable);
            });

            // Delete (bulk)
            $container.on('click', '.dt-delete', function () {
                confirmDelete(rows_selected.slice(), $dataTable);
            });

            // Update Display Order (does NOT mutate rows_selected)
            $container.on('click', '.update-order', function () {
                var items = [];
                $dataTable.find('tbody tr').each(function () {
                    var data = data_table.row(this).data();
                    if (!data || !data.id) {
                        return;
                    }
                    var id = parseInt(data.id, 10);
                    var orderVal = parseInt($('#dish_type_order_' + id).val(), 10);
                    items.push([id, isNaN(orderVal) || orderVal < 0 ? 0 : orderVal]);
                });

                if (!items.length) {
                    notifyError('No dish types available to update order.');
                    return;
                }

                var $btn = $(this);
                $.ajax({
                    type: 'POST',
                    url: $dataTable.data('update-order-url'),
                    headers: { 'X-CSRF-TOKEN': getCsrfToken() },
                    data: { ids: items },
                    beforeSend: function () {
                        $btn.prop('disabled', true);
                    },
                    success: function (response) {
                        App.showNotification(response);
                        data_table.ajax.reload(null, false);
                    },
                    error: function () {
                        notifyError('Unable to update order. Please try again.');
                    },
                    complete: function () {
                        $btn.prop('disabled', false);
                    }
                });
            });
        },

        bindRowActions: function () {
            var $container = $('.data-table-container');
            var $dataTable = $('#dataTable');

            $container.on('click', '.single-status-toggle', function () {
                var id = parseInt($(this).data('id'), 10);
                if (id) {
                    toggleStatusRequest([id], $dataTable);
                }
            });

            $container.on('click', '.single-delete', function () {
                var id = parseInt($(this).data('id'), 10);
                if (id) {
                    confirmDelete([id], $dataTable);
                }
            });
        }
    };
})();

$(document).ready(function () {
    DishType.init();
});
