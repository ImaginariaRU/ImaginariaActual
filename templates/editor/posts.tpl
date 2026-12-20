{include file='editor/header.tpl'}

<div class="im-editor-page">
	<header class="im-editor-page-head">
		<h1>{$aLang.editor_my_posts}</h1>
		<div class="im-editor-head-actions">
			<a href="{router page='topic'}add/" class="im-editor-btn">{$aLang.editor_new_post}</a>
		</div>
	</header>

	{if $aTopics}
		{foreach from=$aTopics item=oTopic}
			<article class="im-editor-card im-editor-post-item">
				<header class="im-editor-draft-head">
					<h2>
						<a href="{$oTopic->getUrl()}">{$oTopic->getTitle()|escape:'html'}</a>
					</h2>
					<div class="im-editor-draft-meta">
						<span>{$oTopic->getBlog()->getTitle()|escape:'html'}</span>
						<span>{date_format date=$oTopic->getDateAdd() format="j F Y, H:i"}</span>
					</div>
				</header>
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
		<div class="im-editor-card im-editor-empty">{$aLang.topic_posts_empty}</div>
	{/if}
</div>

{include file='editor/footer.tpl'}
