{include file='editor/header.tpl'}

<div class="im-editor-page">
	<header class="im-editor-page-head">
		<h1>{$aLang.topic_menu_saved}</h1>
		<div class="im-editor-head-actions">
			<a href="{router page='topic'}add/" class="im-editor-btn">{$aLang.editor_new_post}</a>
		</div>
	</header>

	{if isset($aMsgError) && $aMsgError}
		<div class="im-editor-messages">
			{foreach from=$aMsgError item=aMsg}
				<div class="im-editor-message im-editor-message-error">{if $aMsg.title}<strong>{$aMsg.title|escape:'html'}:</strong> {/if}{$aMsg.msg}</div>
			{/foreach}
		</div>
	{/if}

	{if $aTopics}
		{foreach from=$aTopics item=oTopic}
			<article class="im-editor-card im-editor-draft">
				<header class="im-editor-draft-head">
					<h2>
						<a href="{cfg name='path.root.web'}/{$oTopic->getType()}/edit/{$oTopic->getId()}/">{$oTopic->getTitle()|escape:'html'}</a>
					</h2>
					<div class="im-editor-draft-meta">
						<span>{$oTopic->getBlog()->getTitle()|escape:'html'}</span>
						<span>{date_format date=$oTopic->getDateAdd() format="j F Y, H:i"}</span>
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
					<form method="post" action="{router page='topic'}delete/{$oTopic->getId()}/" class="im-editor-draft-delete" data-confirm="{$aLang.topic_delete_confirm|escape:'html'}">
						<input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}" />
						<input type="hidden" name="from" value="saved" />
						<button type="submit" class="im-editor-btn im-editor-btn-danger">{$aLang.topic_delete}</button>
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
		<div class="im-editor-card im-editor-empty">{$aLang.topic_drafts_empty}</div>
	{/if}
</div>

{include file='editor/footer.tpl'}
