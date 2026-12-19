<section class="block block-topic-options" id="block-topic-options">
	<header class="block-header">
		<h3>{$aLang.topic_options_title}</h3>
	</header>

	<div class="block-content">
		<p>
			<label for="topic_tags">{$aLang.topic_create_tags}:</label>
			<input type="text" id="topic_tags" name="topic_tags" value="{$_aRequest.topic_tags}" form="form-topic-add" class="input-text input-width-full autocomplete-tags-sep" />
			<small class="note">{$aLang.topic_create_tags_notice}</small>
		</p>

		<p>
			<label for="topic_forbid_comment">
				<input type="checkbox" id="topic_forbid_comment" name="topic_forbid_comment" form="form-topic-add" class="input-checkbox" value="1" {if $_aRequest.topic_forbid_comment==1}checked{/if} />
				{$aLang.topic_create_forbid_comment}
			</label>
			<small class="note">{$aLang.topic_create_forbid_comment_notice}</small>
		</p>

		{if $oUserCurrent->isAdministrator()}
			<p>
				<label for="topic_publish_index">
					<input type="checkbox" id="topic_publish_index" name="topic_publish_index" form="form-topic-add" class="input-checkbox" value="1" {if $_aRequest.topic_publish_index==1}checked{/if} />
					{$aLang.topic_create_publish_index}
				</label>
				<small class="note">{$aLang.topic_create_publish_index_notice}</small>
			</p>
		{/if}

		{hook run='topic_schedule_form'}
	</div>
</section>
