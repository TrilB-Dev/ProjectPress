<?php
/**
 * Export class for ProjectPress plugin.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Tools
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Tools;

use ProjectPress\Includes\Functions\Admin\FunctionsExport;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;
use ProjectPress\Includes\Functions\Helpers\UrlHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class Export extends ToolsManager {
    /**
     * Export handler instance.
     *
     * @var FunctionsExport
     * @since 1.0.0
     */
    private FunctionsExport $export_functions;

    /**
     * Constructor for the Export class.
     *
     * @return void
     * @since 1.0.0
     */
    public function __construct(?LoaderHelper $loader = null) {
        parent::__construct(false);
        $this->export_functions = new FunctionsExport();
        ($loader ?? new LoaderHelper())
            ->register_component($this->export_functions, [
                [
                    "type" => "action",
                    "hook" => "admin_post_projectpress_export",
                    "callback" => "export_data",
                ],
            ])
            ->run();
    }
    /**
     * Render the export form.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        ?>
		<div class="card shadow-sm">
			<div class="card-body">
				<h2 class="h5"><?php esc_html_e("Export ProjectPress data", "projectpress"); ?></h2>
				<p class="text-secondary"><?php esc_html_e(
        "Download ProjectPress settings, custom-table records, classifications, taxonomy terms and project content posts as JSON.",
        "projectpress",
    ); ?></p>
				<?php echo wp_kses_post(
        FormFieldHelper::button(esc_html__("Export ProjectPress JSON", "projectpress"), [
            "href" => UrlHelper::admin_action_nonce("projectpress_export", "projectpress_export"),
            "class" => "btn-outline-primary",
        ]),
    ); ?>
			</div>
		</div>
		<?php
    }
    /**
     * Render the export page content.
     *
     * @return void
     * @since 1.0.0
     */
    public function render(): void {
        $this->render_page_content();
    }
}
