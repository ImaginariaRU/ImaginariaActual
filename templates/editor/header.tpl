<!doctype html>
<html lang="ru">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{$sHtmlTitle}</title>
	<link rel="stylesheet" href="{cfg name='path.root.web'}/engine/assets/editor/css/editor.css?v=1">
	{if $sEditorMode == 'medium'}
		<link rel="stylesheet" href="{cfg name='path.root.web'}/engine/assets/editor/vendor/medium-editor/medium-editor.min.css?v=1">
		<link rel="stylesheet" href="{cfg name='path.root.web'}/engine/assets/editor/vendor/medium-editor/themes/default.css?v=1">
	{elseif $sEditorMode == 'markitup'}
		<link rel="stylesheet" href="{cfg name='path.root.web'}/engine/assets/jquery/markitup/skins/simple/style.css?v=1">
		<link rel="stylesheet" href="{cfg name='path.root.web'}/engine/assets/jquery/markitup/sets/default/style.css?v=1">
	{/if}
</head>
<body class="im-editor-body">
<header class="im-editor-topbar">
	<div class="im-editor-topbar-inner">
		<a class="im-editor-brand" href="{cfg name='path.root.web'}/">{$oConfig->GetValue('view.name')|escape:'html'}</a>
		<nav class="im-editor-topnav">
			<a href="{cfg name='path.root.web'}/">{$aLang.editor_go_to_site}</a>
			<a href="{router page='search'}">{$aLang.editor_search}</a>
			<a href="{router page='login'}exit/?security_ls_key={$LIVESTREET_SECURITY_KEY}">{$aLang.exit}</a>
		</nav>
	</div>
</header>
<main class="im-editor-main">
