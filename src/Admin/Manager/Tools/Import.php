<?php
/**
 * ProjectPress JSON import tool.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Tools
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Tools;

use ProjectPress\Includes\Functions\Admin\FunctionsImport;
use ProjectPress\Includes\Functions\Helpers\AlertHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;
use ProjectPress\Includes\Functions\Helpers\UrlHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class Import extends ToolsManager {
    /**
     * Constructor.
     *
     * @param LoaderHelper|null $loader The loader helper instance.
     * @return void
     * @since 1.0.0
     */
    private FunctionsImport $import_functions;
    /**
     * Import functions instance.
     *
     * @param LoaderHelper|null $loader The loader helper instance.
     * @property FunctionsImport $import_functions The import functions instance.
     * @var FunctionsImport
     * @since 1.0.0
     */
    public function __construct(?LoaderHelper $loader = null) {
        parent::__construct(false);
        $this->import_functions = new FunctionsImport();
        ($loader ?? new LoaderHelper())->register_component(
            $this->import_functions,
            [
                ["type" => "action", "hook" => "admin_post_projectpress_import", "callback" => "import_data"],
                ["type" => "action", "hook" => "admin_post_projectpress_import_group_defaults", "callback" => "import_group_defaults"],
            ],
        )->run();
    }
    /**
     * Render the import page content.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        if ("1" === (string) ($_GET["imported"] ?? "")) {
            AlertHelper::render_admin_notice(__("ProjectPress data imported successfully.", "projectpress"), "success");
        }
        if ("1" === (string) ($_GET["defaults_imported"] ?? "")) {
            AlertHelper::render_admin_notice(__("ProjectPress default settings and classifications restored.", "projectpress"), "success");
        }
        ?>
        <div class="row g-4">
            <div class="col-12">
                <form method="post" action="<?php echo esc_url(UrlHelper::admin_action("projectpress_import")); ?>" enctype="multipart/form-data" class="card projectpress-import-form shadow-sm">
                    <?php echo FormFieldHelper::input("action", "projectpress_import", ["type" => "hidden"]); ?>
                    <?php wp_nonce_field("projectpress_import"); ?>
                    <div class="card-body">
                        <h2 class="h5"><?php esc_html_e("Import ProjectPress JSON", "projectpress"); ?></h2>
                        <p class="text-secondary"><?php esc_html_e("Restore a ProjectPress export containing settings, project records, classifications and project content.", "projectpress"); ?></p>
                        <?php echo FormFieldHelper::input(
                            "projectpress_import_file",
                            "",
                            [
                                "id" => "projectpress-import-file",
                                "type" => "file",
                                "class" => "mb-3",
                                "accept" => "application/json,.json",
                                "required" => true,
                            ],
                        ); ?>
                        <?php echo FormFieldHelper::button(__("Import ProjectPress JSON", "projectpress"), ["type" => "submit", "class" => "btn-primary"]); ?>
                    </div>
                </form>
            </div>
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h5"><?php esc_html_e("Restore ProjectPress Defaults", "projectpress"); ?></h2>
                        <p class="text-secondary"><?php esc_html_e("Restore canonical settings and taxonomy terms. Existing user-modified records are retained where the import mechanism supports merging.", "projectpress"); ?></p>
                        <form method="post" action="<?php echo esc_url(UrlHelper::admin_action("projectpress_import_group_defaults")); ?>">
                            <?php wp_nonce_field("projectpress_import_group_defaults", "projectpress_import_group_defaults_nonce"); ?>
                            <?php echo FormFieldHelper::input("action", "projectpress_import_group_defaults", ["type" => "hidden"]); ?>
                            <?php echo FormFieldHelper::checkbox(
                                "confirm_default_reset",
                                "1",
                                __("I understand this restores ProjectPress default settings and classifications.", "projectpress"),
                                ["id" => "projectpress-confirm-defaults", "required" => true],
                            ); ?>
                            <div class="mt-3">
                                <?php echo FormFieldHelper::button(__("Restore Defaults", "projectpress"), ["type" => "submit", "class" => "btn-warning"]); ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the import page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render(): void {
        $this->render_page_content();
    }
}
