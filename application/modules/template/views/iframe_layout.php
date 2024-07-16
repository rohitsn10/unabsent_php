
<!doctype html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none">
<head>
    <?php $this->load->view('includes/head') ?>
</head>

<body>           
    <div class="iframe-page-content">
        <div class="container-fluid">
            <!-- start page title -->
            <div class="row iframe-title">
                <div class="col-md-12">
                    <div class="page-title-box iframe-page-title d-sm-flex align-items-center justify-content-between">
                        <div class="page-title-right">
                            <p class="xp-page-title text-light"><?= $title ?></p>
                        </div>
                        <button class="btn btn-sm close" title="Close" onclick="parent.$.fancybox.close();"><i class="ti-close"></i></button>
                    </div>
                </div>
            </div>
            <!-- end page title -->
            <!-- load messages -->
            <?php $this->load->view('includes/messages') ?>
            <div class="se-pre-con"></div>
            <!-- load custom page -->
            <?php echo $this->load->view($module.'/'.$page) ?>
        </div>
        <!-- container-fluid -->
    </div>

    <script>
        var base_url = '<?php echo base_url(); ?>';
    </script>

    <?php $this->load->view('includes/js') ?>
    <script type="text/javascript">
        $(document).ready(function () {
            $("form :input").attr("autocomplete", "off");
            $('#toTop').remove();
        })
    </script>
</body>

</html>