<!doctype html>
<html lang="en">

<head>
    <?php $this->load->view("includes/head_front") ?>
</head>

<body>
    <div class="container">
        <?php $this->load->view("includes/header_front"); ?>
        <!-- <p style="height: 140px;"></p> -->
        <p style="height: 73px;"></p>
        <div class="loader-wrapper">
            <div class="loader"></div>
        </div>
        <?php echo $this->load->view($module . '/' . $page) ?>
    </div>
    <?php $this->load->view("includes/footer_front"); ?>
    <?php $this->load->view("includes/js_front") ?>
    <script>
        var base_url = '<?php echo base_url(); ?>';
        $(document).ready(function() {
            $("form :input").attr("autocomplete", "off");
            $("body").removeAttr("class");
        });
    </script>
</body>

</html>