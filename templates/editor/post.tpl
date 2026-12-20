{if $oConfig->GetValue('editor.wysiwyg.enabled')}
	{if $oConfig->GetValue('editor.wysiwyg.editor') == 'medium'}
		{assign var=sEditorMode value='medium'}
	{elseif $oConfig->GetValue('editor.wysiwyg.editor') == 'tinymce'}
		{assign var=sEditorMode value='tinymce'}
	{else}
		{assign var=sEditorMode value='markitup'}
	{/if}
{elseif $oConfig->GetValue('editor.markdown.enabled')}
	{assign var=sEditorMode value='markdown'}
{else}
	{assign var=sEditorMode value='markitup'}
{/if}

{capture name='sEditorHeading'}
	{if $sEvent == 'add'}
		{if $sEditorPostType == 'link'}{$aLang.topic_link_title_create}
		{elseif $sEditorPostType == 'question'}{$aLang.topic_question_title_create}
		{else}{$aLang.topic_topic_create}{/if}
	{else}
		{if $sEditorPostType == 'link'}{$aLang.topic_link_title_edit}
		{elseif $sEditorPostType == 'question'}{$aLang.topic_question_title_edit}
		{else}{$aLang.topic_topic_edit}{/if}
	{/if}
{/capture}

{include file='editor/header.tpl'}

<div class="im-editor-page">
	<header class="im-editor-page-head">
		<h1>{$smarty.capture.sEditorHeading}</h1>

		<div class="im-editor-head-actions">
			<a href="{router page='topic'}saved/" class="im-editor-btn im-editor-drafts-btn">{$aLang.topic_menu_saved}{if $iUserCurrentCountTopicDraft} ({$iUserCurrentCountTopicDraft}){/if}</a>
			<div class="im-editor-search">
				<button type="button" id="editor-search-show" class="im-editor-search-show"><svg class="im-editor-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg><span>{$aLang.search_submit}</span></button>
				<form id="editor-search-form" class="im-editor-search-form" action="{router page='search'}topics/" method="GET" hidden="hidden">
					<input type="text" id="editor-search-input" name="q" maxlength="255" placeholder="{$aLang.search}" class="im-editor-input" />
					<button type="submit" class="im-editor-btn im-editor-btn-primary"><svg class="im-editor-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg><span>{$aLang.search_submit}</span></button>
				</form>
			</div>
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

	{if $sEditorPostType == 'topic'}{hook run='add_topic_topic_begin'}{elseif $sEditorPostType == 'link'}{hook run='add_topic_link_begin'}{elseif $sEditorPostType == 'question'}{hook run='add_topic_question_begin'}{/if}

	<form action="" method="POST" enctype="multipart/form-data" id="form-topic-add" class="im-editor-form">
		{if $sEditorPostType == 'link'}{hook run='form_add_topic_link_begin'}{elseif $sEditorPostType == 'question'}{hook run='form_add_topic_question_begin'}{/if}

		<input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}" />
		<input type="hidden" name="topic_type" value="{$sEditorPostType}" />

		<div class="im-editor-grid">
			<div class="im-editor-col-main">
				<section class="im-editor-card">
					<div class="im-editor-field">
						<label for="blog_id">{$aLang.topic_create_blog}</label>
						<select name="blog_id" id="blog_id" class="im-editor-input">
							<option value="0">{$aLang.topic_create_blog_personal}</option>
							{foreach from=$aBlogsAllow item=oBlog}
								<option value="{$oBlog->getId()}" {if $_aRequest.blog_id==$oBlog->getId()}selected="selected"{/if}>{$oBlog->getTitle()|escape:'html'}</option>
							{/foreach}
						</select>
						<small class="im-editor-note">{$aLang.topic_create_blog_notice}</small>
					</div>

					<div class="im-editor-field">
						<label for="topic_title">
							{if $sEditorPostType == 'question'}{$aLang.topic_question_create_title}{else}{$aLang.topic_create_title}{/if}
						</label>
						<input type="text" id="topic_title" name="topic_title" value="{$_aRequest.topic_title|escape:'html'}" class="im-editor-input im-editor-input-title" {if $sEditorPostType == 'question' && $bEditDisabled}readonly="readonly"{/if} />
						<small class="im-editor-note">
							{if $sEditorPostType == 'question'}{$aLang.topic_question_create_title_notice}{else}{$aLang.topic_create_title_notice}{/if}
						</small>
					</div>

					{if $sEditorPostType == 'link'}
						<div class="im-editor-field">
							<label for="topic_link_url">{$aLang.topic_link_create_url}:</label>
							<input type="text" id="topic_link_url" name="topic_link_url" value="{$_aRequest.topic_link_url|escape:'html'}" class="im-editor-input" />
							<small class="im-editor-note">{$aLang.topic_link_create_url_notice}</small>
						</div>
					{/if}

					{if $sEditorPostType == 'question'}
						<div class="im-editor-field im-editor-answers">
							<label>{$aLang.topic_question_create_answers}:</label>
							<ul class="im-editor-answer-list" id="question_list">
								{if isset($_aRequest.answer) && count($_aRequest.answer)>=2}
									{foreach from=$_aRequest.answer item=sAnswer key=i}
										<li>
											<input type="text" value="{$sAnswer|escape:'html'}" name="answer[]" class="im-editor-input" {if $bEditDisabled}disabled="disabled"{/if} />
											{if !$bEditDisabled && $i>1}<button type="button" class="im-editor-icon-btn js-remove-answer" title="{$aLang.topic_question_create_answers_delete}">&times;</button>{/if}
										</li>
									{/foreach}
								{else}
									<li><input type="text" value="" name="answer[]" class="im-editor-input" {if $bEditDisabled}disabled="disabled"{/if} /></li>
									<li><input type="text" value="" name="answer[]" class="im-editor-input" {if $bEditDisabled}disabled="disabled"{/if} /></li>
								{/if}
							</ul>
							{if !$bEditDisabled}
								<button type="button" class="im-editor-link-btn" id="question-add-answer">{$aLang.topic_question_create_answers_add}</button>
							{/if}
						</div>
					{/if}

					<div class="im-editor-field im-editor-field-body">
						<label for="topic_text">
							{if $sEditorPostType == 'link'}{$aLang.topic_link_create_text}
							{elseif $sEditorPostType == 'question'}{$aLang.topic_question_create_text}
							{else}{$aLang.topic_create_text}{/if}
						</label>
						<textarea name="topic_text" id="topic_text" class="im-editor-textarea" rows="20" data-placeholder="{$aLang.topic_create_text|escape:'html'}">{$_aRequest.topic_text}</textarea>
						{if $sEditorMode == 'markdown'}
							<small class="im-editor-note">Markdown</small>
						{/if}
					</div>

					<div class="im-editor-field">
						<label for="topic_tags">{$aLang.topic_create_tags}:</label>
						<div class="im-editor-tags-wrap">
							<input type="text" id="topic_tags" name="topic_tags" value="{$_aRequest.topic_tags|escape:'html'}" class="im-editor-input" autocomplete="off" />
							<ul class="im-editor-tags-suggest" id="topic_tags_suggest" hidden="hidden"></ul>
						</div>
						<small class="im-editor-note">{$aLang.topic_create_tags_notice}</small>
					</div>
				</section>
			</div>

			<aside class="im-editor-col-side">
				<section class="im-editor-card im-editor-options">
					<h2>{$aLang.topic_options_title}</h2>

					<p class="im-editor-option">
						<label for="topic_forbid_comment">
							<input type="checkbox" id="topic_forbid_comment" name="topic_forbid_comment" class="im-editor-checkbox" value="1" {if $_aRequest.topic_forbid_comment==1}checked="checked"{/if} />
							{$aLang.topic_create_forbid_comment}
						</label>
						<small class="im-editor-note">{$aLang.topic_create_forbid_comment_notice}</small>
					</p>

					{if $oUserCurrent->isAdministrator()}
						<p class="im-editor-option">
							<label for="topic_publish_index">
								<input type="checkbox" id="topic_publish_index" name="topic_publish_index" class="im-editor-checkbox" value="1" {if $_aRequest.topic_publish_index==1}checked="checked"{/if} />
								{$aLang.topic_create_publish_index}
							</label>
							<small class="im-editor-note">{$aLang.topic_create_publish_index_notice}</small>
						</p>
					{/if}

					{hook run='topic_schedule_form'}

					<p class="im-editor-option im-editor-option-disabled">
						<label for="topic_hide_later">
							<input type="checkbox" id="topic_hide_later" name="topic_hide_later" class="im-editor-checkbox" value="1" disabled="disabled" />
							{$aLang.topic_schedule_hide_later}
						</label>
					</p>
				</section>
			</aside>
		</div>

		{if $sEditorPostType == 'topic'}{hook run='form_add_topic_topic_end'}{elseif $sEditorPostType == 'link'}{hook run='form_add_topic_link_end'}{elseif $sEditorPostType == 'question'}{hook run='form_add_topic_question_end'}{/if}

		<div class="im-editor-actions">
			<button type="submit" name="submit_topic_publish" id="submit_topic_publish" class="im-editor-btn im-editor-btn-primary">{$aLang.topic_create_submit_publish}</button>
			<button type="submit" name="submit_topic_save" id="submit_topic_save" class="im-editor-btn">{$aLang.topic_create_submit_save}</button>
			<button type="button" id="editor-preview-btn" class="im-editor-btn">{$aLang.topic_create_submit_preview}</button>
		</div>
	</form>

	<section class="im-editor-card im-editor-preview-panel" id="text_preview_panel" hidden="hidden">
		<header class="im-editor-preview-head">
			<h2>{$aLang.topic_create_submit_preview}</h2>
			<button type="button" id="editor-preview-close" class="im-editor-link-btn">{$aLang.topic_create_submit_preview_close}</button>
		</header>
		<div class="im-editor-preview" id="text_preview"></div>
	</section>

	{if $sEditorPostType == 'topic'}{hook run='add_topic_topic_end'}{elseif $sEditorPostType == 'link'}{hook run='add_topic_link_end'}{elseif $sEditorPostType == 'question'}{hook run='add_topic_question_end'}{/if}
</div>

{include file='editor/footer.tpl'}
