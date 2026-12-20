{include file='editor/header.tpl'}

<div class="im-editor-page">
	<header class="im-editor-page-head">
		<h1>{$aLang.topic_menu_scheduled}</h1>
		<div class="im-editor-head-actions">
			<a href="{router page='topic'}add/" class="im-editor-btn">{$aLang.editor_new_post}</a>
		</div>
	</header>

	{if (isset($aMsgError) && $aMsgError) || (isset($aMsgNotice) && $aMsgNotice)}
		<div class="im-editor-messages">
			{if isset($aMsgError) && $aMsgError}
				{foreach from=$aMsgError item=aMsg}
					<div class="im-editor-message im-editor-message-error">{if $aMsg.title}<strong>{$aMsg.title|escape:'html'}:</strong> {/if}{$aMsg.msg}</div>
				{/foreach}
			{/if}
			{if isset($aMsgNotice) && $aMsgNotice}
				{foreach from=$aMsgNotice item=aMsg}
					<div class="im-editor-message im-editor-message-notice">{if $aMsg.title}<strong>{$aMsg.title|escape:'html'}:</strong> {/if}{$aMsg.msg}</div>
				{/foreach}
			{/if}
		</div>
	{/if}

	{if $aTopics}
		{foreach from=$aTopics item=oTopic}
			<article class="im-editor-card im-editor-draft">
				<header class="im-editor-draft-head">
					<h2>
						<a href="{$oTopic->getUrl()}">{$oTopic->getTitle()|escape:'html'}</a>
					</h2>
					<div class="im-editor-draft-meta">
						<span>{$oTopic->getBlog()->getTitle()|escape:'html'}</span>
						<span>{$aLang.topic_scheduled_at}: {date_format date=$aTopicScheduleDates[$oTopic->getId()] format="j F Y, H:i"}</span>
					</div>
				</header>

				<div class="im-editor-draft-preview">
					{if isset($aTopicPreviews[$oTopic->getId()]) && $aTopicPreviews[$oTopic->getId()] != ''}
						{$aTopicPreviews[$oTopic->getId()]|escape:'html'}
					{else}
						<em>{$aLang.topic_draft_no_text}</em>
					{/if}
				</div>

				<footer class="im-editor-draft-actions">
					<a href="{cfg name='path.root.web'}/{$oTopic->getType()}/edit/{$oTopic->getId()}/" class="im-editor-btn">{$aLang.topic_scheduled_edit}</a>
					<form method="post" action="{router page='topic'}scheduled/">
						<input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}" />
						<input type="hidden" name="topic_id" value="{$oTopic->getId()}" />
						<button type="submit" name="submit_topic_publish_now" class="im-editor-btn im-editor-btn-primary">{$aLang.topic_scheduled_publish_now}</button>
						<button type="submit" name="submit_topic_cancel_schedule" class="im-editor-btn">{$aLang.topic_scheduled_cancel}</button>
					</form>
				</footer>
			</article>
		{/foreach}

		{if $aPaging && $aPaging.iCountPage > 1}
			<nav class="im-editor-pagination">
				{if $aPaging.iPrevPage}
					<a href="{$aPaging.sBaseUrl}/page{$aPaging.iPrevPage}/{$aPaging.sGetParams}">&larr; {$aLang.paging_previos}</a>
				{/if}
				<span>{$aPaging.iCurrentPage} / {$aPaging.iCountPage}</span>
				{if $aPaging.iNextPage}
					<a href="{$aPaging.sBaseUrl}/page{$aPaging.iNextPage}/{$aPaging.sGetParams}">{$aLang.paging_next} &rarr;</a>
				{/if}
			</nav>
		{/if}
	{else}
		<div class="im-editor-card im-editor-empty">{$aLang.topic_scheduled_empty}</div>
	{/if}
</div>

{include file='editor/footer.tpl'}
