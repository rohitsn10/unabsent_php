<script>
<?php if ($this->session->userdata('message')) { ?>
    setNotify("success", "<?= $this->session->userdata('message')?>");
<?php } ?>
<?php if ($this->session->userdata('exception')) { ?>
    setNotify("error", "<?= $this->session->userdata('exception')?>");
<?php } ?>
<?php if (validation_errors()) { ?>
    setNotify("error", "<?= validation_errors()?>");
<?php } ?>
</script>
<?php
    $this->session->unset_userdata('message');
    $this->session->unset_userdata('exception');
?>