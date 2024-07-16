<!doctype html>
<html lang="en">

<head>
    <?php $this->load->view("includes/head") ?>
</head>

<body class="xp-vertical">
    <div class="loader-wrapper">
        <div class="loader"></div>
    </div>
    <div id="xp-container">
        <?php $this->load->view("includes/sidebar"); ?>
        <div class="xp-rightbar">

            <!-- Start XP Topbar -->
            <?php $this->load->view("includes/header"); ?>
            <!-- End XP Topbar -->

            <!-- Start XP Contentbar -->
            <div class="xp-contentbar">
                <?php echo $this->load->view($module . '/' . $page) ?>

            </div>
            <!-- End XP Contentbar -->

            <!-- Start XP Footerbar -->
            <?php $this->load->view("includes/footer"); ?>
            <!-- End XP Footerbar -->

        </div>
        <!-- End XP Rightbar -->

    </div>
    <!-- End XP Container -->
    <?php $this->load->view("includes/js") ?>
    <?php $this->load->view('includes/messages') ?>
    <script>
        var base_url = '<?php echo base_url(); ?>';
        $(document).ready(function() {
            $("form :input").attr("autocomplete", "off");
        });
        var lengthMenu = <?php echo get_length_menu(); ?>;
        var pageLength = <?php echo get_page_length(); ?>;
    </script>
</body>

</html>