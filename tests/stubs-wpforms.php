<?php
/**
 * The part of WPForms the plugin talks to: wpforms()->obj( 'form' )->update()
 * and wpforms()->obj( 'process' )->errors. Forms are posts of the type
 * "wpforms" with their data as JSON, as in WPForms.
 *
 * @package CateringMenuManager
 */

/**
 * WPForms itself.
 */
class RMM_WPForms_Stub {
	/** @var RMM_WPForms_Form_Stub */
	public $form;
	/** @var RMM_WPForms_Process_Stub */
	public $process;

	public function __construct() {
		$this->form    = new RMM_WPForms_Form_Stub();
		$this->process = new RMM_WPForms_Process_Stub();
	}

	public function obj( $name ) {
		return 'form' === $name ? $this->form : $this->process;
	}
}

/**
 * Forms.
 */
class RMM_WPForms_Form_Stub {
	public function update( $id, $data ) {
		return (bool) wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( wp_json_encode( wp_unslash( $data ) ) ),
			)
		);
	}
}

/**
 * A submission.
 */
class RMM_WPForms_Process_Stub {
	public $errors = array();
}

/**
 * The WPForms instance.
 *
 * @return RMM_WPForms_Stub
 */
function wpforms() {
	static $instance = null;
	if ( null === $instance ) {
		$instance = new RMM_WPForms_Stub();
	}
	return $instance;
}

/**
 * Show a form.
 *
 * @param int $id Form id.
 */
function wpforms_display( $id ) {
	echo '<form class="wpforms-form" data-id="' . (int) $id . '"></form>';
}
