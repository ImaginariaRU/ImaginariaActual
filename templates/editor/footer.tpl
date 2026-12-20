</main>
<footer class="im-editor-footer" aria-hidden="true"></footer>
<script type="text/javascript">
window.ImaginariaEditor = {
	mode: '{$sEditorMode}',
	previewUrl: '{router page='ajax'}preview/topic/',
	tagsUrl: '{router page='ajax'}autocompleter/tag/',
	securityKey: '{$LIVESTREET_SECURITY_KEY}',
	contentCss: '{cfg name='path.root.web'}/engine/assets/editor/css/editor-content.css'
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
