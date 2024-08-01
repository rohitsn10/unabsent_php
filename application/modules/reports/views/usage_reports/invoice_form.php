<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <form id="rate_form">
                    <input type="hidden" name="userId" id="userId" value="<?= $userId ?>">
                    <input type="hidden" name="avg_attendance" id="avg_attendance" value="<?= $avg_attendance ?>">

                    <div class="form-group">
                        <label for="rate" class="form-label">Rate (₹) <span style="color:red;">*</span></label>
                        <input class="form-control" id="rate" name="rate" type="text" autocomplete="off" />
                    </div>

                    <button type="submit" class="btn btn-primary">Generate</button>
                </form>
                <div id="pdf-container" style="display:none;">
                    <iframe id="pdf-frame" style="width:100%; height:600px; border:none;"></iframe>
                    <button id="download-btn" class="btn btn-success" style="display:none;">Download PDF</button>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    $(document).ready(function() {
        // Define validation rules and messages
        var pdf_url = "<?php echo base_url('reports/usage_reports/force_download'); ?>";
        var redirect_url = "<?php echo base_url('reports/usage_reports/'); ?>";
        $('#rate_form').validate({
            rules: {
                rate: {
                    required: true,
                    number: true, // Ensure the input is a number
                    min: 0 // Ensure the number is non-negative
                }
            },
            messages: {
                rate: {
                    required: "Rate is required",
                    number: "Please enter a valid number",
                    min: "Rate must be a positive number"
                }
            },
            submitHandler: function(form) {
                // Handle form submission
                $.ajax({
                    url: "<?php echo base_url('reports/usage_reports/download_invoice/'); ?>" + $('#userId').val() + '/' + $('#avg_attendance').val(),
                    type: 'POST',
                    data: $(form).serialize(),
                    dataType: 'html', // Expect HTML content
                    success: function(response) {
                        if (response) {
                            // Show the container and load HTML content
                            $('#rate_form').hide();
                            $('#pdf-container').show();
                            $('#pdf-frame').attr('srcdoc', response); // Use srcdoc to load HTML content
                            $('#download-btn').show(); // Show download button
                            parent.reloadData();

                            $('#download-btn').off('click').on('click', function() {
                                window.location.href = pdf_url;
                                setTimeout(function() {
                                    parent.reloadData();
                                    parent.$.fancybox.close(); 
                                }, 1000); // Delay for 1 second to allow download to start
                            });

                            setNotify("success", 'Invoice generated successfully');
                        } else {
                            $('#pdf-container').hide(); // Ensure container is hidden if no response
                            alert('Failed to generate invoice');
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#pdf-container').hide(); // Ensure container is hidden if there's an error
                        alert('An error occurred: ' + error);
                    }
                });
            }
        });
    });
</script>
