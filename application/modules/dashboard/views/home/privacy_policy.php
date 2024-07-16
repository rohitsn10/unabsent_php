<style>
    body { color: #000000 !important; }
</style>
<div class="col-md-6 offset-md-4">
    <a href="<?= base_url() ?>"><img src="<?= get_image("setting", $setting->logo, "list", "url") ?>" class="img-fluid" alt="logo" style="max-width: 50% !important; margin-bottom:50px;"></a>
</div>
<div class="p-4">
    <h1><?= $title;?></h1>
    <?= $data['tContent'];?>
</div>