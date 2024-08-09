$(document).ready(function () {
    "use strict"; // Start of use strict
    var dataTable;

    /* tinymce start */
    tinymce.init({
        selector: '.tinymce',
        height: 300,
        menubar: false,
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'media', 'table', 'help', 'wordcount'
        ],
        toolbar: 'undo redo |' +
            'bold italic | alignleft aligncenter ' +
            'alignright alignjustify | bullist numlist outdent indent | ' +
            'removeformat',
        branding: false,
        content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:16px }',
        autosave_interval: "1s", // Adjust the interval as needed
        autosave_ask_before_unload: false,
    });
    /* tinymce end */

    $('.xp-menu-hamburger').on('click', function (e) {
        setTimeout(function () {
            reloadData();
        }, 500);
        reloadData();
    });

    $(".image_input").change(function () {
        readURL(this);
    });

});

/* Data Table */
function initializeDataTable(id, ajaxUrl, exportUrl, columns, lengthMenu, pageLength) {
    dataTable = $(id).DataTable({
        processing: true,
        order: [],
        serverSide: true,
        responsive: true,
        columns: columns,
        scrollX: true,
        scroller: true,
        ajax: {
            url: ajaxUrl,
            type: "POST",
            data: {}
        },
        dom: '<"top"lfB<"float-right">>rtip',
        buttons: [{
            extend: 'csvHtml5',
            text: 'Export',
            className: 'exportbtn',
            action: function (e, dt, node, config) {
                var searchCriteria = dataTable.search();
                var exportUrlWithSearch = exportUrl + '?' + $.param({
                    search: searchCriteria
                });

                if (dt.rows({ search: 'applied' }).data().length > 0) {
                    window.location.href = exportUrlWithSearch;
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'No export data found',
                        text: 'There is no data to export.',
                        customClass: {
                            confirmButton: 'btn btn-primary'
                        }
                    });
                }
            }
        }],
        destroy: true,
        lengthMenu: lengthMenu,
        pageLength: pageLength,
        initComplete: function () { }
    });
}

function initializeDataTableExpandedRow(id, ajaxUrl, exportUrl, columns, lengthMenu, pageLength, embeddedAjaxUrl, sub_columns, htmldata, subTableID) {
    $(".se-pre-con").fadeIn("slow");
    dataTable = $(id).DataTable({
        processing: true,
        order: [],
        serverSide: true,
        columns: columns,
        ajax: {
            url: ajaxUrl,
            type: "POST",
            data: {}
        },
        dom: '<"top"lfB<"float-right">>rtip',
        buttons: [],
        destroy: true,
        lengthMenu: lengthMenu,
        pageLength: pageLength,
        drawCallback: function (settings) {},
        initComplete: function () {},
        columnDefs: [
            {
                target: 1,
                visible: false,
                searchable: false
            },
        ]
    });

    // Array to track the ids of the details displayed rows
    const detailRows = [];

    dataTable.on('click', 'tbody td.dt-control', function (event) {
        let tr = event.target.closest('tr');
        let row = dataTable.row(tr);
        let idx = detailRows.indexOf(tr.id);

        if (row.child.isShown()) {
            tr.classList.remove('details');
            row.child.hide();
            detailRows.splice(idx, 1);
        } else {
            tr.classList.add('details');
            row.child(formatExpandedRow(embeddedAjaxUrl, sub_columns, htmldata, row.data(), subTableID)).show();

            // Add to the 'open' array
            if (idx === -1) {
                detailRows.push(tr.id);
            }
        }
    });
}


function formatExpandedRow(embeddedAjaxUrl, sub_columns, htmldata, data, subTableID) {
    var container = $('<div>').html(htmldata);
    $('body').append(container);
    var expandedTable = container.find(subTableID);
    var embeddedTable = expandedTable.DataTable({
        processing: true,
        order: [],
        dom : 'rt',
        serverSide: true,
        columns: sub_columns,
        ajax: {
            url: embeddedAjaxUrl + '?id=' + data.id,
            type: "POST",
            data: {}
        },
        destroy: true,
        drawCallback: function (settings) {},
        initComplete: function () {},
    });

    $('.dataTables_processing ').hide();

    return container;
}


function initializeDataTablePrint(id, ajaxUrl, exportUrl, columns, lengthMenu, pageLength) {
    dataTable = $(id).DataTable({
        processing: true,
        order: [],
        serverSide: true,
        responsive: true,
        columns: columns,
        scrollX: true,
        scroller: true,
        ajax: {
            url: ajaxUrl,
            type: "POST",
            data: {}
        },
        dom: '<"top"lfB<"float-right">>rtip',
        buttons: [
            {
                extend: 'csvHtml5',
                text: 'Export CSV',
                className: 'btn-info',
                action: function (e, dt, node, config) {
                    var searchCriteria = dataTable.search();
                    var exportUrlWithSearch = exportUrl + '?' + $.param({
                        search: searchCriteria
                    });

                    if (dt.rows({ search: 'applied' }).data().length > 0) {
                        window.location.href = exportUrlWithSearch;
                    } else {
                        Swal.fire({
                            icon: 'info',
                            title: 'No export data found',
                            text: 'There is no data to export.',
                            customClass: {
                                confirmButton: 'btn btn-primary'
                            }
                        });
                    }
                }
            },
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                className: 'btn-success ml-2',
                exportOptions: {
                    modifier: {
                        search: 'applied'
                    }
                }
            },
            {
                extend: 'pdfHtml5',
                text: 'Export PDF',
                className: 'btn-danger ml-2',
                exportOptions: {
                    modifier: {
                        search: 'applied'
                    }
                }
            }
        ],
        destroy: true,
        lengthMenu: lengthMenu,
        pageLength: pageLength,
        initComplete: function () { }
    });
}

function reloadData() {
    if (dataTable) {
        dataTable.ajax.reload();
    }
}
/* Data Table */

/* select2 start*/
function initializeLazySelect2(selector, ajaxUrl, placeholder = '') {
    $(selector).val(null).trigger('change');
    if ($(selector).data('select2')) {
        $(selector).select2('destroy');
    }

    $.ajax({
        url: ajaxUrl,
        dataType: 'json',
        success: function (data) {
            // Find the option with selected: true and set it as selected
            var selectedOption = data.find(function (item) {
                return item.selected === true;
            });

            // Set preselected value
            if (selectedOption) {
                $(selector).append(new Option(selectedOption.text, selectedOption.id, true, true)).trigger('change');
            }

            // Lazy search initialization
            $(selector).select2({
                placeholder: placeholder,
                allowClear: true,
                ajax: {
                    url: ajaxUrl,
                    dataType: 'json',
                    delay: 250,
                    processResults: function (data) {
                        return {
                            results: data
                        };
                    },
                    cache: false
                },
                data: data,
                escapeMarkup: function (markup) {
                    return markup;
                },
                templateResult: function (data) {
                    return data.text;
                },
                templateSelection: function (data) {
                    return data.text;
                }
            });
        },
        error: function (error) {
            console.error("Error fetching data:", error);
        }
    });
}
/* select2 end */

/* Notification alerts start*/
function setNotify(type, message) {
    $("body").overhang({
        type: type,
        message: message,
        duration: 2,
        html: true,
    });
}
/* Notification alerts end*/

/* Image Upload preview start */
function readURL(input) {
    var preview = $(input).closest('.form-group').find('#imagePreview');
    var previewContainer = $(input).closest('.form-group').find('#imagePreviewContainer');

    if (input.files && input.files[0]) {
        var reader = new FileReader();

        reader.onload = function (e) {
            preview.attr("src", "");
            preview.attr("src", e.target.result);
            previewContainer.removeClass('d-none');
        };

        reader.readAsDataURL(input.files[0]);
    } else {
        preview.attr("src", "");
        previewContainer.addClass('d-none'); // Hide the image preview container
    }
}
/* Image Upload preview end */

/* allow number only start */
function allowNumbers(input) {
    input.value = input.value.replace(/[^0-9]/g, '');
}
/* allow number only end */

/* allow character only start */
function allowCharacters(event) {
    var keyCode = event.keyCode;

    // Allow action keys (arrows, delete, backspace)
    if (keyCode >= 8 && keyCode <= 46) {
        return true;
    }

    // Allow numbers
    if (keyCode >= 65 && keyCode <= 90) {
        return true;
    }

    // Prevent default action for other keys
    event.preventDefault();
    return false;
}
/* allow character only end */

/* fancy box start */
function openFancyBox(url, width, height, afterCloseCallback = function () { }) {
    $.fancybox.open({
        src: url + "?iframe=true",
        overlayShow: true,
        autoScale: true,
        autoDimensions: false,
        modal: true,
        type: 'iframe',
        autoSize: false,
        iframe: {
            css: {
                width: width,
                height: height,
            }
        },
        // afterClose: function() { reloadData(); }
        beforeClose: function () {
            if (afterCloseCallback && typeof afterCloseCallback === 'function') {
                // Call the provided callback before closing the iframe
                afterCloseCallback();
            }
        }
    });
}
/* fancy box end */