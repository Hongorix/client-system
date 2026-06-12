(function () {
    var themeSelect = document.getElementById('theme-select');
    var systemTheme = window.matchMedia('(prefers-color-scheme: dark)');

    function storedTheme() {
        var theme = localStorage.getItem('theme') || 'system';
        return ['light', 'dark', 'system'].indexOf(theme) === -1 ? 'system' : theme;
    }

    function applyTheme(theme) {
        var useDark = theme === 'dark' || (theme === 'system' && systemTheme.matches);
        document.documentElement.classList.toggle('dark', useDark);
        document.documentElement.dataset.theme = theme;
        if (themeSelect) {
            themeSelect.value = theme;
        }
    }

    window.setThemeChoice = function (theme) {
        localStorage.setItem('theme', theme);
        applyTheme(storedTheme());
    };

    applyTheme(storedTheme());

    if (themeSelect) {
        themeSelect.addEventListener('change', function () {
            window.setThemeChoice(themeSelect.value);
        });
        themeSelect.addEventListener('input', function () {
            window.setThemeChoice(themeSelect.value);
        });
    }

    systemTheme.addEventListener('change', function () {
        if (storedTheme() === 'system') {
            applyTheme('system');
        }
    });

    var searchType = document.getElementById('search_type');
    var searchInput = document.getElementById('search');
    var searchPlaceholders = {
        name: 'John Doe',
        email: 'search@mail.com',
        nickname: 'snowman23'
    };

    function updateSearchPlaceholder() {
        if (!searchType || !searchInput) {
            return;
        }

        searchInput.placeholder = searchPlaceholders[searchType.value] || searchPlaceholders.name;
    }

    updateSearchPlaceholder();
    if (searchType) {
        searchType.addEventListener('change', updateSearchPlaceholder);
    }

    var addCustomerModal = document.getElementById('add-customer-modal');
    var openAddCustomerModal = document.getElementById('open-add-customer-modal');
    var closeAddCustomerModal = document.getElementById('close-add-customer-modal');
    var cancelAddCustomerModal = document.getElementById('cancel-add-customer-modal');
    var firstAddCustomerInput = document.getElementById('add_first_name');

    function showAddCustomerModal() {
        if (!addCustomerModal) {
            return;
        }

        addCustomerModal.classList.remove('hidden');
        addCustomerModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        if (firstAddCustomerInput) {
            firstAddCustomerInput.focus();
        }
    }

    function hideAddCustomerModal() {
        if (!addCustomerModal) {
            return;
        }

        addCustomerModal.classList.add('hidden');
        addCustomerModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        if (openAddCustomerModal) {
            openAddCustomerModal.focus();
        }
    }

    if (openAddCustomerModal) {
        openAddCustomerModal.addEventListener('click', showAddCustomerModal);
    }

    if (closeAddCustomerModal) {
        closeAddCustomerModal.addEventListener('click', hideAddCustomerModal);
    }

    if (cancelAddCustomerModal) {
        cancelAddCustomerModal.addEventListener('click', hideAddCustomerModal);
    }

    if (addCustomerModal) {
        addCustomerModal.addEventListener('click', function (event) {
            if (event.target === addCustomerModal) {
                hideAddCustomerModal();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && addCustomerModal && !addCustomerModal.classList.contains('hidden')) {
            hideAddCustomerModal();
        }
    });

    function text(value) {
        return value === null || value === undefined ? '' : String(value);
    }

    function createComment(comment) {
        var wrapper = document.createElement('div');
        wrapper.className = 'rounded-lg bg-gray-50 p-3 dark:bg-gray-800';

        var header = document.createElement('div');
        header.className = 'flex items-center justify-between gap-3';

        var name = document.createElement('span');
        name.className = 'text-sm font-medium text-gray-900 dark:text-gray-100';
        name.textContent = text(comment.operator_name);

        var time = document.createElement('time');
        time.className = 'text-xs text-gray-500 dark:text-gray-400';
        time.textContent = text(comment.created_at);

        var body = document.createElement('p');
        body.className = 'mt-1 text-sm text-gray-700 dark:text-gray-300';
        body.textContent = text(comment.body);

        header.appendChild(name);
        header.appendChild(time);
        wrapper.appendChild(header);
        wrapper.appendChild(body);

        return wrapper;
    }

    function bindCommentForm(form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var button = form.querySelector('button[type="submit"]');
            var error = form.querySelector('.comment-error');
            var list = form.closest('.activity-card').querySelector('.comments-list');
            var data = new FormData(form);

            if (button) {
                button.disabled = true;
            }
            if (error) {
                error.classList.add('hidden');
                error.textContent = '';
            }

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: data
            })
                .then(function (response) {
                    return response.json().then(function (json) {
                        if (!response.ok) {
                            throw json;
                        }
                        return json;
                    });
                })
                .then(function (json) {
                    list.appendChild(createComment(json.comment));
                    form.reset();
                })
                .catch(function (json) {
                    var message = json && json.errors ? Object.values(json.errors)[0] : (json.error || 'Comment could not be saved');
                    if (error) {
                        error.textContent = message;
                        error.classList.remove('hidden');
                    }
                })
                .finally(function () {
                    if (button) {
                        button.disabled = false;
                    }
                });
        });
    }

    function createActivity(activity, csrfToken) {
        var article = document.createElement('article');
        article.className = 'activity-card rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900';
        article.dataset.activityId = text(activity.id);

        var top = document.createElement('div');
        top.className = 'flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between';

        var content = document.createElement('div');
        var badge = document.createElement('span');
        badge.className = 'rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-200';
        badge.textContent = text(activity.activity_label);
        var details = document.createElement('p');
        details.className = 'mt-3 text-sm text-gray-900 dark:text-gray-100';
        details.textContent = text(activity.details);
        content.appendChild(badge);
        content.appendChild(details);

        var created = document.createElement('time');
        created.className = 'text-sm text-gray-500 dark:text-gray-400';
        created.textContent = text(activity.created_at);

        top.appendChild(content);
        top.appendChild(created);

        var comments = document.createElement('div');
        comments.className = 'mt-4 space-y-3';
        var heading = document.createElement('h3');
        heading.className = 'text-sm font-medium text-gray-900 dark:text-gray-100';
        heading.textContent = 'Comments';
        var list = document.createElement('div');
        list.className = 'comments-list space-y-2';
        (activity.comments || []).forEach(function (comment) {
            list.appendChild(createComment(comment));
        });

        var form = document.createElement('form');
        form.method = 'post';
        form.action = '/activities/' + encodeURIComponent(text(activity.id)) + '/comments';
        form.className = 'comment-form space-y-2';

        var token = document.createElement('input');
        token.type = 'hidden';
        token.name = 'csrf_token';
        token.value = csrfToken;

        var commentLabel = document.createElement('label');
        commentLabel.className = 'sr-only';
        commentLabel.textContent = 'Comment';

        var textarea = document.createElement('textarea');
        textarea.name = 'body';
        textarea.rows = 2;
        textarea.maxLength = 2000;
        textarea.className = 'block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder-gray-400';
        textarea.placeholder = 'Add a comment';

        var actions = document.createElement('div');
        actions.className = 'flex items-center justify-between gap-3';

        var error = document.createElement('p');
        error.className = 'comment-error hidden text-sm text-red-700 dark:text-red-300';

        var submit = document.createElement('button');
        submit.type = 'submit';
        submit.className = 'inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300';
        submit.textContent = 'Add comment';

        actions.appendChild(error);
        actions.appendChild(submit);
        form.appendChild(token);
        form.appendChild(commentLabel);
        form.appendChild(textarea);
        form.appendChild(actions);
        bindCommentForm(form);

        comments.appendChild(heading);
        comments.appendChild(list);
        comments.appendChild(form);
        article.appendChild(top);
        article.appendChild(comments);

        return article;
    }

    document.querySelectorAll('.comment-form').forEach(bindCommentForm);

    var loadMore = document.getElementById('load-more-activities');
    if (loadMore) {
        loadMore.addEventListener('click', function () {
            var cursor = loadMore.dataset.nextCursor;
            if (!cursor) {
                return;
            }

            loadMore.disabled = true;
            fetch(loadMore.dataset.url + '?cursor=' + encodeURIComponent(cursor), {
                headers: {
                    'Accept': 'application/json'
                }
            })
                .then(function (response) {
                    return response.json().then(function (json) {
                        if (!response.ok) {
                            throw json;
                        }
                        return json;
                    });
                })
                .then(function (json) {
                    var list = document.getElementById('activity-list');
                    (json.activities || []).forEach(function (activity) {
                        list.appendChild(createActivity(activity, json.csrf_token));
                    });
                    loadMore.dataset.nextCursor = json.next_cursor || '';
                    if (!json.next_cursor) {
                        loadMore.classList.add('hidden');
                    }
                })
                .finally(function () {
                    loadMore.disabled = false;
                });
        });
    }
})();
