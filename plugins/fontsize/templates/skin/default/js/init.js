jQuery(document).ready(function ($) {

    $('.Fontsize-Controls').bind('click.fontsize', function () {
        Step = $(this).attr('data-fontsize-action') == 'up' ? Fontsize_Step : -Fontsize_Step;
        $(this).closest('.topic-content').css('font-size', parseInt($(this).closest('.topic-content').css('font-size')) + Step);
    });

});
