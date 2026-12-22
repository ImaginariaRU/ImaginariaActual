<!doctype html>
<html lang="ru">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{$sHtmlTitle}</title>
	<link rel="stylesheet" href="{cfg name='path.public.web'}/assets/editor/css/editor.css?v=4">
	{if $sEditorMode == 'medium'}
		<link rel="stylesheet" href="{cfg name='path.public.web'}/assets/editor/vendor/medium-editor/medium-editor.min.css?v=1">
		<link rel="stylesheet" href="{cfg name='path.public.web'}/assets/editor/vendor/medium-editor/themes/default.css?v=1">
	{elseif $sEditorMode == 'markitup'}
		<link rel="stylesheet" href="{cfg name='path.public.web'}/assets/jquery/markitup/skins/synio/style.css?v=1">
		<link rel="stylesheet" href="{cfg name='path.public.web'}/assets/jquery/markitup/sets/synio/style.css?v=1">
	{/if}
</head>
<body class="im-editor-body">
<header class="im-editor-topbar">
	<div class="im-editor-topbar-inner">
		<a class="im-editor-brand" href="{cfg name='path.root.web'}/">{$oConfig->GetValue('view.name')|escape:'html'}</a>
		<nav class="im-editor-topnav">
			<a href="{router page='topic'}saved/" {if $sAction == 'topic' && $sEvent == 'saved'}class="is-active"{/if}>{$aLang.topic_menu_saved}</a>
			<a href="{router page='topic'}scheduled/" {if $sAction == 'topic' && $sEvent == 'scheduled'}class="is-active"{/if}>{$aLang.topic_menu_scheduled}</a>
			<a href="{router page='topic'}published/" class="im-editor-topnav-hide-mobile{if $sAction == 'topic' && $sEvent == 'published'} is-active{/if}">{$aLang.editor_my_posts}</a>
			<a href="{cfg name='path.root.web'}/" class="im-editor-topnav-site im-editor-topnav-hide-mobile">{$aLang.editor_go_to_site}</a>
		</nav>
	</div>
</header>
<main class="im-editor-main">
