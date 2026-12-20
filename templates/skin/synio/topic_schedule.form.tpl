<div class="topic-schedule" id="topic-schedule" data-label-schedule="{$aLang.topic_schedule_submit_schedule|escape:'html'}">
	<p>
		<label for="topic_schedule_publish">
			<input type="checkbox" id="topic_schedule_publish" name="topic_schedule_publish" class="input-checkbox" value="1" form="form-topic-add" {if $bScheduleEnabled}checked{/if} />
			{$aLang.topic_schedule_label}
		</label>
	</p>
	<div class="topic-schedule-fields" id="topic-schedule-fields" style="{if !$bScheduleEnabled}display: none;{/if}">
		<label for="topic_schedule_at">{$aLang.topic_schedule_at}:</label>
		<input type="datetime-local" id="topic_schedule_at" name="topic_schedule_at" form="form-topic-add" value="{$sScheduleAt|escape:'html'}" min="{$sScheduleMin|escape:'html'}" class="input-text input-width-full" />
		<small class="note">{$aLang.topic_schedule_hint} {$sScheduleNow}</small>
	</div>
	<script type="text/javascript" src="{cfg name='path.root.web'}/engine/assets/template/js/topic_schedule.js" defer></script>
</div>
