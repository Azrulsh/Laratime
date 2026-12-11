$(document).ready(function () {

    var activeSub = $(document).find('.active-sub');
    if (activeSub.length > 0) {
        activeSub.parent().show();
        activeSub.parent().parent().find('.arrow').addClass('open');
        activeSub.parent().parent().addClass('open');
    }

    $('.datatable').each(function() {
        var options = {
            retrieve: true,
            paging: !$(this).data('server-paginated'),
            searching: !$(this).data('server-paginated'),
            ordering: !$(this).data('server-paginated'),
            info: !$(this).data('server-paginated'),
            dom: 'frtip<"actions">',
            columnDefs: [],
            "iDisplayLength": 100,
            "aaSorting": []
        };

        if ($(this).hasClass('dt-select')) {
            options.select = {
                style: 'multi',
                selector: 'td:first-child'
            };

            options.columnDefs.push({
                orderable: false,
                className: 'select-checkbox',
                targets: 0
            });
        }

        $(this).dataTable(options);
    });

    if (typeof window.route_mass_crud_entries_destroy !== 'undefined') {
        $('.datatable').siblings('.actions').append(
            $('<button type="button" class="btn btn-xs btn-danger js-delete-selected">Delete selected</button>')
                .css({marginTop: '0.755em', marginLeft: '20px'})
        );
    }

    $(document).on('click', '.js-delete-selected', function () {
        var button = $(this);
        var table = button.closest('.actions').siblings('.datatable').DataTable();
        var ids = [];
        $(table.rows({selected: true}).nodes()).each(function () {
            ids.push($(this).data('entry-id'));
        });
        if (!ids.length) {
            window.alert('Select at least one record.');
            return;
        }
        if (!window.confirm('Delete the selected records?')) {
            return;
        }
        button.prop('disabled', true);
        $.ajax({
            method: 'POST',
            url: window.route_mass_crud_entries_destroy,
            headers: {'Accept': 'application/json'},
            data: {_token: window._token, ids: ids}
        }).done(function () {
            window.location.reload();
        }).fail(function (xhr) {
            var payload = xhr.responseJSON || {};
            var errors = payload.errors || payload;
            var messages = [];
            $.each(errors, function (key, value) {
                if ($.isArray(value)) {
                    messages = messages.concat(value);
                }
            });
            window.alert(messages.length ? messages.join('\n') : 'Deletion failed. Refresh the page and check your permissions before trying again.');
        }).always(function () {
            button.prop('disabled', false);
        });
    });

    $(document).on('click', '.datatable #select-all', function () {
        var table = $(this).closest('table').DataTable();
        var rows = table.rows({page: 'current', search: 'applied'});
        if (this.checked) {
            rows.select();
        } else {
            rows.deselect();
        }
    });
    $('.mass').click(function () {
        if ($(this).is(":checked")) {
            $('.single').each(function () {
                if ($(this).is(":checked") == false) {
                    $(this).click();
                }
            });
        } else {
            $('.single').each(function () {
                if ($(this).is(":checked") == true) {
                    $(this).click();
                }
            });
        }
    });

    $('.page-sidebar').on('click', 'li > a', function (e) {

        if ($('body').hasClass('page-sidebar-closed') && $(this).parent('li').parent('.page-sidebar-menu').size() === 1) {
            return;
        }

        var hasSubMenu = $(this).next().hasClass('sub-menu');

        if ($(this).next().hasClass('sub-menu always-open')) {
            return;
        }

        var parent = $(this).parent().parent();
        var the = $(this);
        var menu = $('.page-sidebar-menu');
        var sub = $(this).next();

        var autoScroll = menu.data("auto-scroll");
        var slideSpeed = parseInt(menu.data("slide-speed"));
        var keepExpand = menu.data("keep-expanded");

        if (keepExpand !== true) {
            parent.children('li.open').children('a').children('.arrow').removeClass('open');
            parent.children('li.open').children('.sub-menu:not(.always-open)').slideUp(slideSpeed);
            parent.children('li.open').removeClass('open');
        }

        var slideOffeset = -200;

        if (sub.is(":visible")) {
            $('.arrow', $(this)).removeClass("open");
            $(this).parent().removeClass("open");
            sub.slideUp(slideSpeed, function () {
                if (autoScroll === true && $('body').hasClass('page-sidebar-closed') === false) {
                    if ($('body').hasClass('page-sidebar-fixed')) {
                        menu.slimScroll({
                            'scrollTo': (the.position()).top
                        });
                    }
                }
            });
        } else if (hasSubMenu) {
            $('.arrow', $(this)).addClass("open");
            $(this).parent().addClass("open");
            sub.slideDown(slideSpeed, function () {
                if (autoScroll === true && $('body').hasClass('page-sidebar-closed') === false) {
                    if ($('body').hasClass('page-sidebar-fixed')) {
                        menu.slimScroll({
                            'scrollTo': (the.position()).top
                        });
                    }
                }
            });
        }
        if (hasSubMenu == true || $(this).attr('href') == '#') {
            e.preventDefault();
        }
    });

});