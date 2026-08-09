/**
 * Copyright since 2026 Tecnoacquisti.com
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

(function () {
    'use strict';

    var notice = window.tecPsImgFixHtaccessNotice || {};

    if (!notice.enabled || document.getElementById('tecpsimgfix-htaccess-notice')) {
        return;
    }

    function createRepairForm() {
        var form = document.createElement('form');
        var action = document.createElement('button');
        var repairInput = document.createElement('input');

        form.action = notice.actionUrl;
        form.method = 'post';
        form.className = 'tecpsimgfix-htaccess-notice-form';

        repairInput.name = 'tecpsimgfix_repair_notice';
        repairInput.type = 'hidden';
        repairInput.value = '1';
        form.appendChild(repairInput);

        action.className = 'btn btn-default btn-sm';
        action.type = 'submit';
        action.appendChild(document.createTextNode(notice.actionLabel || ''));
        form.appendChild(action);

        return form;
    }

    function buildNotice() {
        var wrapper = document.createElement('div');
        var icon = document.createElement('i');
        var message = document.createElement('span');

        wrapper.id = 'tecpsimgfix-htaccess-notice';
        wrapper.className = 'alert alert-warning tecpsimgfix-htaccess-notice';
        wrapper.setAttribute('role', 'alert');

        icon.className = 'icon icon-warning';
        wrapper.appendChild(icon);

        message.className = 'tecpsimgfix-htaccess-notice-message';
        message.appendChild(document.createTextNode(notice.message || ''));
        wrapper.appendChild(message);

        if (notice.actionUrl && notice.actionLabel) {
            wrapper.appendChild(createRepairForm());
        }

        return wrapper;
    }

    function getTarget() {
        return document.querySelector('#content')
            || document.querySelector('.content-div')
            || document.querySelector('.page-content')
            || document.querySelector('main')
            || document.body;
    }

    function insertNotice() {
        var target = getTarget();

        if (!target || document.getElementById('tecpsimgfix-htaccess-notice')) {
            return;
        }

        target.insertBefore(buildNotice(), target.firstChild);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', insertNotice);
    } else {
        insertNotice();
    }
}());
