<div class="im-editor-modal" id="window_upload_img" hidden="hidden">
	<div class="im-editor-modal-box" role="dialog" aria-modal="true" aria-labelledby="image-upload-title">
		<header class="im-editor-modal-head">
			<h3 id="image-upload-title">{$aLang.uploadimg}</h3>
			<button type="button" class="im-editor-modal-close" data-image-close>&times;</button>
		</header>

		<div class="im-editor-modal-tabs">
			<button type="button" class="is-active" data-image-tab="pc">{$aLang.uploadimg_from_pc}</button>
			<button type="button" data-image-tab="link">{$aLang.uploadimg_from_link}</button>
		</div>

		<form method="POST" action="" enctype="multipart/form-data" id="image-upload-pc" class="im-editor-modal-panel" data-image-panel="pc">
			<div class="im-editor-field">
				<label for="img_file">{$aLang.uploadimg_file}:</label>
				<input type="file" name="img_file" id="img_file" class="im-editor-input" />
			</div>

			{hook run="uploadimg_source"}

			<div class="im-editor-field">
				<label for="form-image-align">{$aLang.uploadimg_align}:</label>
				<select name="align" id="form-image-align" class="im-editor-input">
					<option value="">{$aLang.uploadimg_align_no}</option>
					<option value="left">{$aLang.uploadimg_align_left}</option>
					<option value="right">{$aLang.uploadimg_align_right}</option>
					<option value="center">{$aLang.uploadimg_align_center}</option>
				</select>
			</div>

			<div class="im-editor-field">
				<label for="form-image-title">{$aLang.uploadimg_title}:</label>
				<input type="text" name="title" id="form-image-title" class="im-editor-input" />
			</div>

			{hook run="uploadimg_additional"}

			<div class="im-editor-modal-actions">
				<button type="submit" class="im-editor-btn im-editor-btn-primary">{$aLang.uploadimg_submit}</button>
				<button type="button" class="im-editor-btn" data-image-close>{$aLang.uploadimg_cancel}</button>
			</div>
		</form>

		<form method="POST" action="" enctype="multipart/form-data" id="image-upload-link" class="im-editor-modal-panel" data-image-panel="link" hidden="hidden">
			<div class="im-editor-field">
				<label for="img_url">{$aLang.uploadimg_url}:</label>
				<input type="text" name="img_url" id="img_url" value="https://" class="im-editor-input" />
			</div>

			<div class="im-editor-field">
				<label for="form-image-url-align">{$aLang.uploadimg_align}:</label>
				<select name="align" id="form-image-url-align" class="im-editor-input">
					<option value="">{$aLang.uploadimg_align_no}</option>
					<option value="left">{$aLang.uploadimg_align_left}</option>
					<option value="right">{$aLang.uploadimg_align_right}</option>
					<option value="center">{$aLang.uploadimg_align_center}</option>
				</select>
			</div>

			<div class="im-editor-field">
				<label for="form-image-url-title">{$aLang.uploadimg_title}:</label>
				<input type="text" name="title" id="form-image-url-title" class="im-editor-input" />
			</div>

			{hook run="uploadimg_link_additional"}

			<div class="im-editor-modal-actions">
				<button type="button" class="im-editor-btn im-editor-btn-primary" id="image-insert-url">{$aLang.uploadimg_link_submit_paste}</button>
				<button type="submit" class="im-editor-btn">{$aLang.uploadimg_link_submit_load}</button>
				<button type="button" class="im-editor-btn" data-image-close>{$aLang.uploadimg_cancel}</button>
			</div>
		</form>

		<div class="im-editor-modal-error" id="image-upload-error" hidden="hidden"></div>
	</div>
</div>
