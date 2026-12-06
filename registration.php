<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('REGCAPTCHA');
    session_start();
}

$sRegSessionId = session_id();
$sCaptchaUrl = '/kcaptcha.php?' . rawurlencode(session_name()) . '=' . rawurlencode($sRegSessionId);
$sCaptchaUrlHtml = htmlspecialchars($sCaptchaUrl, ENT_QUOTES, 'UTF-8');
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Регистрация / Имажинария</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1">
    <script src="/templates/skin/synio/js/reguser_script.js"></script>
    <link href="/templates/favicon/favicon.ico?v1" rel="shortcut icon">
    <style>
	body {
	    padding: 0;
	    margin: 0;
	    background: #fbfcfc;
	    font-size: 12px;
	    font-family: Verdana, "Helvetica Neue", Helvetica, Arial, sans-serif;
	    line-height: 18px;
	    color: #000;
	}
	#wrapper{
	    display: flex;
	    flex-direction: column;
	    height: 100vh;
	}
	.content{
	    flex-grow: 99;
	    display: flex;
	    flex-direction: column;
	    
	    justify-content: center;
	    align-items: center;
	}
	
	.form{
	    background: white;
	    padding: 0.5rem 2rem;
	    box-shadow: 0 3px 6px rgb(0 0 0 / 16%), 0 3px 6px rgb(0 0 0 / 23%), inset 0 0 0 rgb(0 0 0 / 50%);
	    
	    min-height: 10rem;
	    min-width: 10rem;
	}
	
	.row{					
	    margin-bottom: .5rem;
	}			
	.p{
	    margin: 2rem 0;
	}
	.center{
	    max-width: 1300px;
	    margin: 0 auto;
	}
	
	.input-text{
	    font-size: 100%;
	    margin: 0;
	    vertical-align: baseline;
	    width: 150px;
	    padding: 5px;
	    border: 1px solid #c9c9c9;
	    -webkit-box-shadow: 0 2px 4px rgb(0 0 0 / 7%) inset;
	    box-shadow: 0 2px 4px rgb(0 0 0 / 7%) inset;
	    border-radius: 3px;
	    -moz-box-sizing: border-box;
	    -webkit-box-sizing: border-box;
	    box-sizing: border-box;
	    margin-bottom: 1rem;
	}
	.input-width-full {
		width: 100%;
	}
	
	.input-text:focus {
		border-color: #57BCEB;
		-webkit-box-shadow: 0 2px 4px rgb(0 0 0 / 7%) inset, 0 0 3px #00a8ff;
		box-shadow: 0 2px 4px rgb(0 0 0 / 7%) inset, 0 0 3px #00a8ff;
		outline: none;
	}
	label {
	    display: block;
	    margin-bottom: 3px;
    }
	
	.button{
	    display: inline-block;
	    padding: .5rem;
	    text-align: center;
	    border: 1px solid #dfe3e8;
	    border-radius: 5px;
	    font-size: 100%;
	    line-height: 15px;
	    color: #434343;
	    background: #fbfcfc;
	    background: -moz-linear-gradient(top, #fbfcfc 0%, #f0f2f5 100%);
	    background: -webkit-gradient(linear, left top, left bottom, color-stop(0%,#fbfcfc), color-stop(100%,#f0f2f5));
	    background: -webkit-linear-gradient(top, #fbfcfc 0%,#f0f2f5 100%);
	    background: -o-linear-gradient(top, #fbfcfc 0%,#f0f2f5 100%);
	    background: -ms-linear-gradient(top, #fbfcfc 0%,#f0f2f5 100%);
	    background: linear-gradient(top, #fbfcfc 0%,#f0f2f5 100%);
	    font-family: Verdana, sans-serif;
	    cursor: pointer;
	    text-decoration: none;
	    *margin-right: 5px;
	}
	.button:hover {
		text-decoration: none;
		background: #f0f2f5;
	}
	.button:active {			
	    box-shadow: 0 0 3px rgb(0 0 0 / 30%) inset;
	}
	
	h1, h2, h3, h4, h5, h6 {
	    font-size: 13px;
	    line-height: 1.6em;
	    font-weight: normal;
	    margin: 0;
	    font-family: 'PT Sans', Arial, sans-serif;
	}
	
	#header {
	    background: #090909;
	    height: 51px;
	    margin: 0 auto;
	    position: relative;
	    width :100%;
	}
	
	#header .site-name {
	    font-size: 25px;
	    line-height: 1em;
	    float: left;
	    padding-top: 11px;
	    margin-right: 30px;
	    margin-left: 18px;
	}
	#header .site-name a {
	    color: #fff;
	    text-decoration: none;
	}
	#header .site-name a:hover {
	    color: #eee;
      }
	
	.anim{
	    transition: opacity .2s, transform .2s;
	}
	
	.reg_form.hide{
	    opacity: 0;
	    transform: translateY(-10rem) scaleY(0);
	}
	
	.form.hide{
	    padding: 0;
	    display: none;
	}
	
	.loading{
	    display: block;
	    opacity: 1;
	    transform: translateY(0) scaleY(1);
	    min-height: 12rem;
	    overflow: hidden;
	}
	.loading.hide{
	    display: none;
	    opacity: 0;
	    transform: translateY(10rem) scaleY(0);
	}
	
	.success{
	    color:  #009688;
	    display: block;
	    opacity: 1;
	    transform: translateY(0) scaleY(1);
	}
	.fail{
	    color:  #e91e63;
	    display: block;
	    opacity: 1;
	    transform: translateY(0) scaleY(1);
	}
	.success.hide{
	    display: none;
	    opacity: 0;
	    transform: translateY(10rem) scaleY(0);
	}
	.fail.hide{
	    display: none;
	    opacity: 0;
	    transform: translateY(10rem) scaleY(0);
	}
	
		

	@keyframes roll {
	    10% {
		transform: rotateX(0deg) rotateY(0deg) rotateZ(0deg);
	    }
	    30% {
		transform: rotateX(120deg) rotateY(240deg) rotateZ(0deg) translateX(40px) translateY(40px);
	    }
	    50% {
		transform: rotateX(240deg) rotateY(480deg) rotateZ(0deg) translateX(-40px) translateY(-40px);
	    }
	    70% {
		transform: rotateX(360deg) rotateY(720deg) rotateZ(0deg);
	    }
	    90% {
		transform: rotateX(480deg) rotateY(960deg) rotateZ(0deg);
	    }
	}
	
	.die_content{
	    /*transform: translate(-110px,-80px);*/
	    position: relative;
		min-height: 15rem;
		min-width: 15rem;
	}
	.die {
	    position: absolute;
	    width: 100%;
	    height: 100%;
	    transform-style: preserve-3d;
	    transition: transform 0.5s ease-out;
	    cursor: pointer;
	    transform: rotateX(-53deg);
	}
	.die.rolling {
	    animation: roll 3s linear;
	}
	.die[data-face="1"] {
	    transform: rotateX(-53deg) rotateY(0deg);
	}
	.die[data-face="2"] {
	    transform: rotateX(-53deg) rotateY(72deg);
	}
	.die[data-face="3"] {
	    transform: rotateX(-53deg) rotateY(144deg);
	}
	.die[data-face="4"] {
	    transform: rotateX(-53deg) rotateY(216deg);
	}
	.die[data-face="5"] {
	    transform: rotateX(-53deg) rotateY(288deg);
	}
	.die[data-face="16"] {
	    transform: rotateX(127deg) rotateY(-72deg);
	}
	.die[data-face="17"] {
	    transform: rotateX(127deg) rotateY(-144deg);
	}
	.die[data-face="18"] {
	    transform: rotateX(127deg) rotateY(-216deg);
	}
	.die[data-face="19"] {
	    transform: rotateX(127deg) rotateY(-288deg);
	}
	.die[data-face="20"] {
	    transform: rotateX(127deg) rotateY(-360deg);
	}
	.die[data-face="6"] {
	    transform: rotateX(11deg) rotateZ(180deg) rotateY(0deg);
	}
	.die[data-face="7"] {
	    transform: rotateX(11deg) rotateZ(180deg) rotateY(72deg);
	}
	.die[data-face="8"] {
	    transform: rotateX(11deg) rotateZ(180deg) rotateY(144deg);
	}
	.die[data-face="9"] {
	    transform: rotateX(11deg) rotateZ(180deg) rotateY(216deg);
	}
	.die[data-face="10"] {
	    transform: rotateX(11deg) rotateZ(180deg) rotateY(288deg);
	}
	.die[data-face="11"] {
	    transform: rotateX(11deg) rotateY(-252deg);
	}
	.die[data-face="12"] {
	    transform: rotateX(11deg) rotateY(-324deg);
	}
	.die[data-face="13"] {
	    transform: rotateX(11deg) rotateY(-396deg);
	}
	.die[data-face="14"] {
	    transform: rotateX(11deg) rotateY(-468deg);
	}
	.die[data-face="15"] {
	    transform: rotateX(11deg) rotateY(-540deg);
	}
	.die .face {
	    position: absolute;
	    left: 50%;
	    top: 0;
	    margin: 0 -50px;
	    border-left: 50px solid transparent;
	    border-right: 50px solid transparent;
	    border-bottom: 86px solid rgba(30, 180, 20, 0.75);
	    width: 0px;
	    height: 0px;
	    transform-style: preserve-3d;
	    backface-visibility: hidden;
	    counter-increment: steps 1;
	    
	    transition: border-bottom-color .8s ease-in;
	}
	.die.bad .face{
	    border-bottom-color: #e91e63bf;
	}
	.die .face:before {
	    content: counter(steps);
	    position: absolute;
	    top: 21.5px;
	    left: -100px;
	    color: #fff;
	    text-shadow: 0px -1px 1px #525252;
	    font-size: 43px;
	    text-align: center;
	    line-height: 77.4px;
	    width: 200px;
	    height: 86px;
	}
	.die .face:nth-child(1) {
	    transform: rotateY(0deg) translateZ(33.5px) translateY(-12.9px) rotateX(53deg);
	}
	.die .face:nth-child(2) {
	    transform: rotateY(-72deg) translateZ(33.5px) translateY(-12.9px) rotateX(53deg);
	}
	.die .face:nth-child(3) {
	    transform: rotateY(-144deg) translateZ(33.5px) translateY(-12.9px) rotateX(53deg);
	}
	.die .face:nth-child(4) {
	    transform: rotateY(-216deg) translateZ(33.5px) translateY(-12.9px) rotateX(53deg);
	}
	.die .face:nth-child(5) {
	    transform: rotateY(-288deg) translateZ(33.5px) translateY(-12.9px) rotateX(53deg);
	}
	.die .face:nth-child(16) {
	    transform: rotateY(-108deg) translateZ(33.5px) translateY(121.26px) rotateZ(180deg) rotateX(53deg);
	}
	.die .face:nth-child(17) {
	    transform: rotateY(-36deg) translateZ(33.5px) translateY(121.26px) rotateZ(180deg) rotateX(53deg);
	}
	.die .face:nth-child(18) {
	    transform: rotateY(36deg) translateZ(33.5px) translateY(121.26px) rotateZ(180deg) rotateX(53deg);
	}
	.die .face:nth-child(19) {
	    transform: rotateY(108deg) translateZ(33.5px) translateY(121.26px) rotateZ(180deg) rotateX(53deg);
	}
	.die .face:nth-child(20) {
	    transform: rotateY(180deg) translateZ(33.5px) translateY(121.26px) rotateZ(180deg) rotateX(53deg);
	}
	.die .face:nth-child(6) {
	    transform: rotateY(360deg) translateZ(75px) translateY(54.18px) rotateZ(180deg) rotateX(-11deg);
	}
	.die .face:nth-child(7) {
	    transform: rotateY(288deg) translateZ(75px) translateY(54.18px) rotateZ(180deg) rotateX(-11deg);
	}
	.die .face:nth-child(8) {
	    transform: rotateY(216deg) translateZ(75px) translateY(54.18px) rotateZ(180deg) rotateX(-11deg);
	}
	.die .face:nth-child(9) {
	    transform: rotateY(144deg) translateZ(75px) translateY(54.18px) rotateZ(180deg) rotateX(-11deg);
	}
	.die .face:nth-child(10) {
	    transform: rotateY(72deg) translateZ(75px) translateY(54.18px) rotateZ(180deg) rotateX(-11deg);
	}
	.die .face:nth-child(11) {
	    transform: rotateY(252deg) translateZ(75px) translateY(54.18px) rotateX(-11deg);
	}
	.die .face:nth-child(12) {
	    transform: rotateY(324deg) translateZ(75px) translateY(54.18px) rotateX(-11deg);
	}
	.die .face:nth-child(13) {
	    transform: rotateY(396deg) translateZ(75px) translateY(54.18px) rotateX(-11deg);
	}
	.die .face:nth-child(14) {
	    transform: rotateY(468deg) translateZ(75px) translateY(54.18px) rotateX(-11deg);
	}
	.die .face:nth-child(15) {
	    transform: rotateY(540deg) translateZ(75px) translateY(54.18px) rotateX(-11deg);
	}

	.captcha-wrap {
	    display: flex;
	    align-items: center;
	    gap: 10px;
	    margin: 4px 0 6px;
	}
	.captcha-image {
	    display: block;
	    cursor: pointer;
	    border: 1px solid #ddd;
	}
	.captcha-refresh {
	    font-size: 11px;
	    color: #777;
	}
    </style>
</head>
<body>

 <div id="wrapper">
    <header id="header" role="banner">	
	<div class='center'>
	<h1 class="site-name"><a href="/">Имажинария</a></h1>
	</div>
    </header>
    <div class='content'>
	<div class='form'>			
	    <div class='reg_form anim'>

		<div class='p'>
		    <label>Логин: </label>
		    <div><input type="text" size="20" maxlength="65" name="login" id="login" value="" class="input-text input-width-full" required ></div>
		
			<label>Email: </label>
			<div><input type="email" size="20" maxlength="65" name="email" id="email" value="" class="input-text input-width-full" required ></div>
		</div>	
		<div class='p'>
			<label>Пароль: </label>
			<div><input type="password" size="20" maxlength="65" name="pass1" id="pass1" value="" class="input-text input-width-full" required ></div>
		
			<label>Пароль еще разик: </label>
			<div><input type="password" size="20" maxlength="65" name="pass2" id="pass2" value="" class="input-text input-width-full" required ></div>
		</div>

		<div class='p'>
			<label for="captcha">Капча (6–8 символов): </label>
			<div class="captcha-wrap">
				<img id="captcha-image" src="<?= $sCaptchaUrlHtml ?>" alt="Капча" class="captcha-image"
				     onclick="this.src='<?= $sCaptchaUrlHtml ?>&n='+Math.random();">
				<a href="#" class="captcha-refresh" onclick="document.getElementById('captcha-image').src='<?= $sCaptchaUrlHtml ?>&n='+Math.random(); return false;">обновить</a>
			</div>
			<div>
				<input type="text" name="captcha" id="captcha" value="" maxlength="8" minlength="6"
				       pattern="[A-Za-z0-9]{6,8}" autocomplete="off" autocapitalize="off" spellcheck="false"
				       class="input-text input-width-full" required>
			</div>
			<input type="hidden" id="reg_sid" value="<?= htmlspecialchars($sRegSessionId, ENT_QUOTES, 'UTF-8') ?>">
		</div>

		<div class='p'><button type="button" id='registration' class='button'>Зарегистрироваться</button></div>
	    </div>
	    
	    
	    
	    <p class='success anim hide'>
		    Аккаунт создан. Мы отправили письмо для активации на указанный e-mail. Проверьте почту и папку «Спам».
	    </p>
	    
	    <p class='fail anim hide'>
		
	    </p>
	    
	    
	<div class='loading anim hide'>
		<!--div id="diceFieald" class="widther">
		    <div class="scene">
			<div class="cube stop-1">
			 <div class="cube__face cube__face--1">⚀</div> 
			 <div class="cube__face cube__face--2">⚁</div> 
			 <div class="cube__face cube__face--3">⚂</div> 
			 <div class="cube__face cube__face--4">⚃</div> 
			 <div class="cube__face cube__face--5">⚄</div> 
			 <div class="cube__face cube__face--6">⚅</div>
			</div>
		    </div>
		</div-->
		<div class="die_content">
			<div class="die">
			    <figure class="face face-1"></figure>
			    <figure class="face face-2"></figure>
			    <figure class="face face-3"></figure>
			    <figure class="face face-4"></figure>
			    <figure class="face face-5"></figure>
			    <figure class="face face-6"></figure>
			    <figure class="face face-7"></figure>
			    <figure class="face face-8"></figure>
			    <figure class="face face-9"></figure>
			    <figure class="face face-10"></figure>
			    <figure class="face face-11"></figure>
			    <figure class="face face-12"></figure>
			    <figure class="face face-13"></figure>
			    <figure class="face face-14"></figure>
			    <figure class="face face-15"></figure>
			    <figure class="face face-16"></figure>
			    <figure class="face face-17"></figure>
			    <figure class="face face-18"></figure>
			    <figure class="face face-19"></figure>
			    <figure class="face face-20"></figure>
			</div>
		    </div>
	    </div>
	    
	</div>
	
	
    </div>
</div>
</body>
</html>
