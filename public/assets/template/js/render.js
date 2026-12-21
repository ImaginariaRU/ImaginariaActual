(function (window, document) {
    'use strict';

    var config = window.ImaginariaTextRender || null;
    if (!config) {
        return;
    }

    var currentUser = config.currentUser || null;
    var resolveUrl = config.resolveUrl || '';
    var SKIP_TAGS = {
        SCRIPT: 1,
        STYLE: 1,
        NOSCRIPT: 1,
        TEXTAREA: 1,
        INPUT: 1,
        SELECT: 1,
        OPTION: 1,
        CODE: 1,
        PRE: 1,
        A: 1
    };

    var mentionCache = {};
    var fetchQueue = {};
    var fetchTimer = null;
    var fetchInFlight = false;
    var scanTimer = null;
    var dirtyRoots = [];

    function hasOwn(obj, key) {
        return Object.prototype.hasOwnProperty.call(obj, key);
    }

    function isSkippedNode(node) {
        var el = node && node.nodeType === 1 ? node : (node ? node.parentNode : null);
        while (el && el.nodeType === 1) {
            if (SKIP_TAGS[(el.tagName || '').toUpperCase()]) {
                return true;
            }
            if (el.getAttribute && el.getAttribute('data-no-render') !== null) {
                return true;
            }
            el = el.parentNode;
        }
        return false;
    }

    function eachTextNode(root, callback) {
        if (!root) {
            return;
        }
        if (root.nodeType === 3) {
            if (!isSkippedNode(root)) {
                callback(root);
            }
            return;
        }
        if (root.nodeType !== 1 && root.nodeType !== 9 && root.nodeType !== 11) {
            return;
        }
        if (root.nodeType === 1 && isSkippedNode(root)) {
            return;
        }
        var child = root.firstChild;
        while (child) {
            var next = child.nextSibling;
            if (child.nodeType === 3) {
                if (!isSkippedNode(child)) {
                    callback(child);
                }
            } else if (child.nodeType === 1 || child.nodeType === 11) {
                eachTextNode(child, callback);
            }
            child = next;
        }
    }

    function processTextNode(node, missing) {
        if (!node.parentNode) {
            return;
        }
        var text = node.nodeValue;
        if (!text || text.length < 2) {
            return;
        }
        if (text.indexOf('@') === -1 && !/%username%/i.test(text)) {
            return;
        }

        var re = /%username%|@([A-Za-z0-9_-]+)/gi;
        var tokens = [];
        var m;
        while ((m = re.exec(text)) !== null) {
            var token = m[0];
            if (token.charAt(0) === '@') {
                if (m.index > 0 && /[A-Za-z0-9_]/.test(text.charAt(m.index - 1))) {
                    continue;
                }
                var loginKey = m[1].toLowerCase();
                if (!hasOwn(mentionCache, loginKey)) {
                    missing[loginKey] = true;
                    continue;
                }
                var info = mentionCache[loginKey];
                if (!info) {
                    continue;
                }
                tokens.push({
                    start: m.index,
                    end: m.index + token.length,
                    login: info.login,
                    url: info.url
                });
            } else if (currentUser && currentUser.login && currentUser.webPath) {
                tokens.push({
                    start: m.index,
                    end: m.index + token.length,
                    login: currentUser.login,
                    url: currentUser.webPath
                });
            }
        }

        if (!tokens.length) {
            return;
        }

        var frag = document.createDocumentFragment();
        var pos = 0;
        var i;
        for (i = 0; i < tokens.length; i++) {
            var t = tokens[i];
            if (t.start > pos) {
                frag.appendChild(document.createTextNode(text.substring(pos, t.start)));
            }
            var a = document.createElement('a');
            a.className = 'ls-user';
            a.href = t.url;
            a.appendChild(document.createTextNode(t.login));
            frag.appendChild(a);
            pos = t.end;
        }
        if (pos < text.length) {
            frag.appendChild(document.createTextNode(text.substring(pos)));
        }
        node.parentNode.replaceChild(frag, node);
    }

    function scheduleRoot(root) {
        if (!root) {
            return;
        }
        dirtyRoots.push(root);
        if (scanTimer) {
            return;
        }
        scanTimer = window.setTimeout(function () {
            scanTimer = null;
            runScan();
        }, 50);
    }

    function queueMentions(logins) {
        var i;
        for (i = 0; i < logins.length; i++) {
            var login = logins[i];
            if (!hasOwn(mentionCache, login) && !hasOwn(fetchQueue, login)) {
                fetchQueue[login] = true;
            }
        }
        if (fetchTimer) {
            return;
        }
        fetchTimer = window.setTimeout(flushMentions, 50);
    }

    function finishMentions(requested, usersMap) {
        var i;
        if (usersMap) {
            var key;
            for (key in usersMap) {
                if (hasOwn(usersMap, key)) {
                    mentionCache[String(key).toLowerCase()] = usersMap[key];
                }
            }
        }
        for (i = 0; i < requested.length; i++) {
            if (!hasOwn(mentionCache, requested[i])) {
                mentionCache[requested[i]] = null;
            }
        }
        fetchInFlight = false;
        scheduleRoot(document.body);
        if (Object.keys(fetchQueue).length) {
            fetchTimer = window.setTimeout(flushMentions, 0);
        }
    }

    function flushMentions() {
        fetchTimer = null;
        if (fetchInFlight) {
            fetchTimer = window.setTimeout(flushMentions, 50);
            return;
        }
        var requested = [];
        var login;
        for (login in fetchQueue) {
            if (hasOwn(fetchQueue, login)) {
                requested.push(login);
            }
        }
        fetchQueue = {};
        if (!requested.length) {
            return;
        }
        if (!resolveUrl) {
            var j;
            for (j = 0; j < requested.length; j++) {
                mentionCache[requested[j]] = null;
            }
            return;
        }

        fetchInFlight = true;
        var payload = JSON.stringify(requested);
        if (window.ls && typeof window.ls.ajax === 'function') {
            window.ls.ajax(resolveUrl, {logins: payload}, function (result) {
                finishMentions(requested, result && result.aUsers ? result.aUsers : null);
            }, {
                error: function () {
                    finishMentions(requested, null);
                }
            });
        } else if (window.jQuery) {
            window.jQuery.post(resolveUrl, {
                logins: payload,
                security_ls_key: window.LIVESTREET_SECURITY_KEY || ''
            }, function (result) {
                finishMentions(requested, result && result.aUsers ? result.aUsers : null);
            }, 'json').fail(function () {
                finishMentions(requested, null);
            });
        } else {
            finishMentions(requested, null);
        }
    }

    function runScan() {
        var roots = dirtyRoots;
        dirtyRoots = [];
        if (!roots.length) {
            return;
        }
        var missing = {};
        var i;
        for (i = 0; i < roots.length; i++) {
            eachTextNode(roots[i], function (node) {
                processTextNode(node, missing);
            });
        }
        var missingList = [];
        var login;
        for (login in missing) {
            if (hasOwn(missing, login)) {
                missingList.push(login);
            }
        }
        if (missingList.length) {
            queueMentions(missingList);
        }
    }

    function start() {
        if (!document.body) {
            return;
        }
        scheduleRoot(document.body);

        if (window.MutationObserver) {
            var observer = new window.MutationObserver(function (mutations) {
                var i;
                for (i = 0; i < mutations.length; i++) {
                    var mutation = mutations[i];
                    if (mutation.type === 'childList') {
                        var j;
                        for (j = 0; j < mutation.addedNodes.length; j++) {
                            var added = mutation.addedNodes[j];
                            if (added.nodeType === 1 || added.nodeType === 3 || added.nodeType === 11) {
                                scheduleRoot(added);
                            }
                        }
                    } else if (mutation.type === 'characterData') {
                        scheduleRoot(mutation.target);
                    }
                }
            });
            observer.observe(document.body, {
                childList: true,
                subtree: true,
                characterData: true
            });
        }

        if (window.jQuery) {
            window.jQuery(document).ajaxComplete(function () {
                scheduleRoot(document.body);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})(window, document);
