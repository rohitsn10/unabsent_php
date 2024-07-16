<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
<meta name="description" content="<?= (!empty($setting->description) ? $setting->description : null) ?>">
<meta name="keywords" content="<?= (!empty($setting->keywords) ? $setting->keywords : null) ?>">
<meta name="author" content="<?= (!empty($setting->author) ? $setting->author : null) ?>">
<title><?= (!empty($setting->title) ? $setting->title : null) ?> :: <?= (!empty($title) ? $title : null) ?></title>
<link rel="shortcut icon" href="<?= get_image("setting", $setting->favicon, "list", "url") ?>" type="image/x-icon">
<!-- css -->
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/bootstrap.min.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/icons.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/plugins/datatables/datatables.min.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/style.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/plugins/select2/select2.min.css') ?>"/>
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/overhang.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/bootstrap-datepicker.min.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/jquery.fancybox.css') ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/plugins/multiselect/css/multi-select.dist.css'); ?>" />
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/custom.css'); ?>" />
<script>var base_url = '<?php echo base_url(); ?>';</script>
<script src="<?= base_url('assets/js/jquery.min.js') ?>" type="text/javascript"></script>
<!-- Google Map Code start -->
<script>
    <?php if($this->uri->segment(2) == 'role'){ ?>
        securePage();
    <?php } ?>
</script>


<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDlnL9RGbuKE1Cl7vv9ic7lknEYXrSr-ZU" type="text/javascript"></script>
<script src="<?= base_url('assets/js/polygon.min.js') ?>" type="text/javascript"></script>
<script src="<?= base_url('assets/js/GeoJSON.js') ?>" type="text/javascript"></script>
<script src="<?= base_url('assets/js/bootstrap-datepicker.min.js') ?>"></script>
<script src="<?= base_url('assets/js/jquery.quicksearch.js') ?>" type="text/javascript"></script>
<script src="<?= base_url('assets/plugins/multiselect/js/jquery.multi-select.js') ?>" type="text/javascript"></script>
<!-- Google Map Code end -->
<?php
    $this->general->autologout();
?>