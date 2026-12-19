{include file='header.tpl' menu_content='create'}

<h2 class="page-header">{$aLang.topic_scheduled_title}</h2>

{if count($aTopics)>0}
	{foreach from=$aTopics item=oTopic}
		<article class="topic">
			<header class="topic-header">
				<h1 class="topic-title word-wrap">
					<a href="{$oTopic->getUrl()}">{$oTopic->getTitle()|escape:'html'}</a>
				</h1>
				<div class="topic-info">
					<a href="{$oTopic->getBlog()->getUrlFull()}" class="topic-blog">{$oTopic->getBlog()->getTitle()|escape:'html'}</a>
				</div>
			</header>
			<div class="topic-content">
				<p><strong>{$aLang.topic_scheduled_at}:</strong> {date_format date=$aTopicScheduleDates[$oTopic->getId()] format="j F Y, H:i"}</p>
				<form action="{router page='topic'}scheduled/" method="post">
					<input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}" />
					<input type="hidden" name="topic_id" value="{$oTopic->getId()}" />
					<button type="submit" name="submit_topic_publish_now" class="button button-primary">{$aLang.topic_scheduled_publish_now}</button>
					<button type="submit" name="submit_topic_cancel_schedule" class="button">{$aLang.topic_scheduled_cancel}</button>
					<a href="{cfg name='path.root.web'}/{$oTopic->getType()}/edit/{$oTopic->getId()}/" class="button">{$aLang.topic_scheduled_edit}</a>
				</form>
			</div>
		</article>
	{/foreach}

	{include file='paging.tpl' aPaging=$aPaging}
{else}
	<p>{$aLang.topic_scheduled_empty}</p>
{/if}

{include file='footer.tpl'}
