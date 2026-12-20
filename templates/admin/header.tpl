<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$sAdminTitle|default:'Админка'} — {cfg name='view.name'}</title>
    <link rel="stylesheet" href="{cfg name='path.root.web'}/templates/admin/assets/admin.css?v=6">
</head>
<body>
<div class="adm-shell">
    <aside class="adm-sidebar">
        <a class="adm-brand" href="{router page='admin'}">Админка</a>
        <nav class="adm-nav">
            <a class="adm-nav-item{if $sAdminSection == 'blogs'} is-active{/if}" href="{router page='admin'}blogs/">Блоги</a>
            <a class="adm-nav-item{if $sAdminSection == 'topics'} is-active{/if}" href="{router page='admin'}topics/">Посты</a>
            <a class="adm-nav-item{if $sAdminSection == 'wall'} is-active{/if}" href="{router page='admin'}wall/">Стена</a>
            <a class="adm-nav-item{if $sAdminSection == 'tags'} is-active{/if}" href="{router page='admin'}tags/">Теги</a>
            <div class="adm-nav-sep"></div>
            <a class="adm-nav-item{if $sAdminSection == 'users'} is-active{/if}" href="{router page='admin'}users/">Пользователи</a>
            <a class="adm-nav-item{if $sAdminSection == 'bans'} is-active{/if}" href="{router page='admin'}bans/">Бан-лист</a>
            {hook run='admin_nav_items'}
            <a class="adm-nav-item{if $sAdminSection == 'invites'} is-active{/if}" href="{router page='admin'}invites/">Инвайты</a>
            <div class="adm-nav-sep"></div>
            <a class="adm-nav-item{if $sAdminSection == 'pages'} is-active{/if}" href="{router page='admin'}pages/">Статические страницы</a>
            <a class="adm-nav-item{if $sAdminSection == 'webcodes'} is-active{/if}" href="{router page='admin'}webcodes/">Веб-коды</a>
            <a class="adm-nav-item{if $sAdminSection == 'userfields'} is-active{/if}" href="{router page='admin'}userfields/">Поля контактов</a>
            <a class="adm-nav-item{if $sAdminSection == 'emails'} is-active{/if}" href="{router page='admin'}emails/">Домены регистрации</a>
            <div class="adm-nav-sep"></div>
            <a class="adm-nav-item{if $sAdminSection == 'cache'} is-active{/if}" href="{router page='admin'}cache/">Сброс кэшей</a>
            <div class="adm-nav-sep"></div>
            <a class="adm-nav-item{if $sAdminSection == 'mailqueue'} is-active{/if}" href="{router page='admin'}mailqueue/">Очередь писем</a>
        </nav>
        <div class="adm-sidebar-footer">
            <a href="{cfg name='path.root.web'}/">← На сайт</a>
        </div>
    </aside>
    <main class="adm-main">
        <header class="adm-topbar">
            <h1>{$sAdminTitle}</h1>
            <div class="adm-user">
                {if $oUserCurrent}{$oUserCurrent->getLogin()|escape:'html'}{/if}
            </div>
        </header>
        <div class="adm-content">
