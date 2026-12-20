<div class="im-editor-schedule" id="topic-schedule" data-label-schedule="{$aLang.topic_schedule_submit_schedule|escape:'html'}">
	<p class="im-editor-option">
		<label for="topic_schedule_publish">
			<input type="checkbox" id="topic_schedule_publish" name="topic_schedule_publish" class="im-editor-checkbox" value="1" form="form-topic-add" {if $bScheduleEnabled}checked{/if} />
			{$aLang.topic_schedule_label}
		</label>
	</p>
	<div class="im-editor-schedule-fields" id="topic-schedule-fields" style="{if !$bScheduleEnabled}display: none;{/if}">
		<label for="topic_schedule_at">{$aLang.topic_schedule_at}:</label>
		<input type="datetime-local" id="topic_schedule_at" name="topic_schedule_at" form="form-topic-add" value="{$sScheduleAt|escape:'html'}" min="{$sScheduleMin|escape:'html'}" class="im-editor-input" />
		<small class="im-editor-note">{$aLang.topic_schedule_hint} {$sScheduleNow}</small>
	</div>
</div>
<script type="text/javascript" src="{cfg name='path.root.web'}/engine/assets/template/js/topic_schedule.js" defer></script>
