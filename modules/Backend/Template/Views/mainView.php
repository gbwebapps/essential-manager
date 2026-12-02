<?= $this->extend('backend/template/mainView') ?>

<?= $this->section('afterNavbarTopView') ?>

    <?= $this->include(\Modules\Backend\Template\Config\Views::FORM_STYLE_PARTIAL); ?>
    <?= $this->include(\Modules\Backend\Template\Config\Views::NAVIGATION_PARTIAL); ?>

    <script type="module" src="<?= esc(base_url('assets/js/backend/ManagerPanelErrors.js'),'attr'); ?>"></script>
    <script type="module" src="<?= esc(base_url('assets/js/backend/ManagerPdfColors.js'),'attr'); ?>"></script>
<?= $this->endSection() ?>
