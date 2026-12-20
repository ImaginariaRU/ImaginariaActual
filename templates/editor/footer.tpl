</main>
<footer class="im-editor-footer" aria-hidden="true"></footer>
<script type="text/javascript">
window.ImaginariaEditor = {
	mode: '{$sEditorMode}',
	previewUrl: '{router page='ajax'}preview/topic/',
	tagsUrl: '{router page='ajax'}autocompleter/tag/',
	uploadUrl: '{router page='ajax'}upload/image/',
	securityKey: '{$LIVESTREET_SECURITY_KEY}',
	contentCss: '{cfg name='path.root.web'}/engine/assets/editor/css/editor-content.css',
	lang: {
		b: '{$aLang.panel_b|escape:'javascript'}',
		i: '{$aLang.panel_i|escape:'javascript'}',
		s: '{$aLang.panel_s|escape:'javascript'}',
		u: '{$aLang.panel_u|escape:'javascript'}',
		quote: '{$aLang.panel_quote|escape:'javascript'}',
		code: '{$aLang.panel_code|escape:'javascript'}',
		ul: '{$aLang.panel_list|escape:'javascript'}',
		ol: '{$aLang.panel_list|escape:'javascript'}',
		li: '{$aLang.panel_list_li|escape:'javascript'}',
		image: '{$aLang.panel_image|escape:'javascript'}',
		video: '{$aLang.panel_video|escape:'javascript'}',
		url: '{$aLang.panel_url|escape:'javascript'}',
		user: '{$aLang.panel_user|escape:'javascript'}',
		clear: '{$aLang.panel_clear_tags|escape:'javascript'}',
		cut: '{$aLang.panel_cut|escape:'javascript'}',
		videoPrompt: '{$aLang.panel_video_promt|escape:'javascript'}',
		urlPrompt: '{$aLang.panel_url_promt|escape:'javascript'}',
		userPrompt: '{$aLang.panel_user_promt|escape:'javascript'}'
	}
};
</script>
{if $sEditorMode == 'medium'}
	<script src="{cfg name='path.root.web'}/engine/assets/editor/vendor/medium-editor/medium-editor.min.js"></script>
{elseif $sEditorMode == 'tinymce'}
	<script src="{cfg name='path.root.web'}/engine/assets/tinymce-jq/tiny_mce.js"></script>
{elseif $sEditorMode == 'markitup'}
	<script src="{cfg name='path.root.web'}/engine/assets/jquery/jquery-1.7.2.js"></script>
	<script src="{cfg name='path.root.web'}/engine/assets/jquery/markitup/jquery.markitup.js"></script>
{/if}
<script src="{cfg name='path.root.web'}/engine/assets/editor/js/editor.js?v=1"></script>
</body>
</html>
