<div class="profile">
	{hook run='profile_top_begin' oUserProfile=$oUserProfile}

	<table class="avatar_nick_name">
		<tr>
			<td>
				<a href="{$oUserProfile->getUserWebPath()}" class="avatar"><img src="{$oUserProfile->getProfileAvatarPath(100)}" alt="avatar" itemprop="photo" /></a>
			</td>
			<td>
				<h2 class="page-header user-login word-wrap {if !$oUserProfile->getProfileName()}no-user-name{/if}" itemprop="nickname">{$oUserProfile->getLogin()}</h2>
			
				{if $oUserProfile->getProfileName()}
					<p class="user-name" itemprop="name">{$oUserProfile->getProfileName()|escape:'html'}</p>
				{/if}

				<div class="clear">
					{if $oUserCurrent && $oUserCurrent->getId()!=$oUserProfile->getId()}
						<a href="{router page='talk'}add/?talk_users={$oUserProfile->getLogin()}"><button type="submit"  class="send_message"><i></i><span>{$aLang.user_write_prvmsg}</span></button></a>
					{/if}

					{include file='actions/ActionProfile/friend_item.tpl' oUserFriend=$oUserProfile->getUserFriend()}
				</div>
			</td>
		</tr>
	</table>
	<div class="celar"></div>
	
	{hook run='profile_top_end' oUserProfile=$oUserProfile}
</div>