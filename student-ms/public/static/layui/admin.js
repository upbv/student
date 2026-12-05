/**
 * 学生管理系统 · 后台框架脚本
 * 侧边导航、多标签页、折叠、用户菜单
 */
layui.use(['form', 'layer'], function () {
    var form = layui.form,
        layer = layui.layer,
        $ = layui.$;

    var HOME = '/dashboard';
    var layout = $('#appLayout');
    var homeLoaded = false;

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    /* ==================== 侧边导航 ==================== */

    function loadMenu() {
        function showMenuMessage(html) {
            $('#sideMenu').html('<div class="nav-empty">' + html + '</div>');
        }

        $.get('/login/menus', function (res) {
            if (res.code !== 1) {
                // 会话已失效：整页回到登录页，不保留后台顶栏和用户信息
                window.top.location.href = '/login';
                return;
            }

            if (!res.data || !res.data.length) {
                showMenuMessage('当前账号未分配菜单权限<br>请联系系统管理员<br><a href="/logout" target="_top">退出登录</a>');
                return;
            }

            var html = '';
            res.data.forEach(function (group, index) {
                var open = index === 0 ? ' open' : '';
                html += '<div class="nav-group' + open + '">';
                html += '<div class="nav-title">';
                if (group.icon) {
                    html += '<i class="layui-icon ' + esc(group.icon) + '"></i>';
                }
                html += '<span>' + esc(group.name) + '</span>';
                html += '<i class="layui-icon layui-icon-right arrow"></i>';
                html += '</div>';

                if (group.children && group.children.length) {
                    html += '<div class="nav-sub">';
                    group.children.forEach(function (sub) {
                        html += '<a href="javascript:;" data-url="' + esc(sub.path) + '">';
                        if (sub.icon) {
                            html += '<i class="layui-icon ' + esc(sub.icon) + '"></i>';
                        }
                        html += '<span>' + esc(sub.name) + '</span>';
                        html += '</a>';
                    });
                    html += '</div>';
                }
                html += '</div>';
            });

            $('#sideMenu').html(html);
            syncMenu(currentLayId());
        }, 'json').fail(function () {
            showMenuMessage('菜单加载失败，请刷新页面重试');
        });
    }

    function currentLayId() {
        var tab = $('#tabTitle .tab-item.active');
        return tab.length ? tab.attr('lay-id') : HOME;
    }

    // 标签切换后同步左侧菜单的选中状态与展开分组
    function syncMenu(layId) {
        var path = (layId || '').replace(/^\//, '');
        var links = $('#sideMenu a[data-url]').removeClass('active');
        var target = links.filter(function () {
            return $(this).attr('data-url') === path;
        });

        if (!target.length) { return; }

        target.addClass('active');
        var group = target.closest('.nav-group');
        $('#sideMenu .nav-group').not(group).removeClass('open');
        group.addClass('open');
    }

    // 展开 / 收起分组（手风琴：同时只展开一组）
    $('#sideMenu').on('click', '.nav-title', function () {
        var group = $(this).closest('.nav-group');
        var isOpen = group.hasClass('open');
        $('#sideMenu .nav-group').removeClass('open');
        if (!isOpen) {
            group.addClass('open');
        }
    });

    // 打开功能页
    $('#sideMenu').on('click', 'a[data-url]', function () {
        var url = $(this).attr('data-url');
        var title = $(this).find('span').text();
        openTab(title, '/' + url);
    });

    /* ==================== 多标签页 ==================== */

    function openTab(title, url) {
        var layId = url.charAt(0) === '/' ? url : '/' + url;
        var exist = $('#tabTitle .tab-item[lay-id="' + layId + '"]');
        if (exist.length) {
            activateTab(layId);
            return;
        }

        var frameId = 'frame_' + layId.replace(/[^a-zA-Z0-9]/g, '_');

        var tab = $('<div class="tab-item"><span></span>' +
            '<i class="layui-icon layui-icon-close tab-close" title="关闭"></i></div>');
        tab.attr('lay-id', layId).attr('data-frame', frameId);
        tab.find('span').text(title);
        $('#tabTitle').append(tab);

        $('<iframe frameborder="0" scrolling="auto"></iframe>')
            .attr('id', frameId)
            .attr('name', frameId)
            .attr('data-layid', layId)
            .attr('src', url)
            .appendTo('#tabContent');

        activateTab(layId);
    }

    function activateTab(layId) {
        $('#tabTitle .tab-item').removeClass('active')
            .filter('[lay-id="' + layId + '"]').addClass('active');

        $('#tabContent iframe').removeClass('active')
            .filter('[data-layid="' + layId + '"]').addClass('active');

        var tab = $('#tabTitle .tab-item[lay-id="' + layId + '"]');
        $('#headTitle').text(tab.find('span').first().text() || '控制台');

        syncMenu(layId);

        // 回到控制台时刷新一次，保证工作台数据是最新的
        if (layId === HOME) {
            var homeFrame = document.getElementById('mainFrame');
            if (homeLoaded && homeFrame) {
                homeFrame.src = homeFrame.src;
            }
            homeLoaded = true;
        }

        var node = tab.get(0);
        if (node && node.scrollIntoView) {
            node.scrollIntoView({block: 'nearest', inline: 'nearest'});
        }
    }

    // 点击标签切换
    $('#tabTitle').on('click', '.tab-item', function (e) {
        if ($(e.target).hasClass('tab-close')) { return; }
        activateTab($(this).attr('lay-id'));
    });

    // 关闭标签
    $('#tabTitle').on('click', '.tab-close', function (e) {
        e.stopPropagation();
        var tab = $(this).closest('.tab-item');
        var layId = tab.attr('lay-id');

        if (layId === HOME) {
            layer.msg('控制台页不可关闭', {icon: 0});
            return;
        }

        var wasActive = tab.hasClass('active');
        $('#' + tab.attr('data-frame')).remove();
        tab.remove();

        if (wasActive) {
            activateTab(HOME);
        }
    });

    /* ==================== 顶栏操作 ==================== */

    // 折叠侧栏（折叠后鼠标移入可临时展开）
    $('#foldSide').on('click', function () {
        layout.toggleClass('folded');
        var folded = layout.hasClass('folded');
        $(this).find('i').attr('class', 'layui-icon ' +
            (folded ? 'layui-icon-spread-left' : 'layui-icon-shrink-right'));
    });

    // 刷新当前页
    $('#refreshTab').on('click', function () {
        var frame = $('#tabContent iframe.active');
        if (frame.length) {
            frame.attr('src', frame.attr('src'));
        }
    });

    // 全屏
    $('#fullScreen').on('click', function () {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else {
            document.exitFullscreen();
        }
    });

    // 用户菜单
    $('#userBox').on('click', function (e) {
        e.stopPropagation();
        $(this).toggleClass('open');
    });

    $(document).on('click', function () {
        $('#userBox').removeClass('open');
    });

    // 用户菜单中的「个人资料」：在框架内打开标签页
    $('#userMenu').on('click', '[data-tab]', function (e) {
        e.stopPropagation();
        var url = $(this).data('tab');
        var title = $(this).text().trim();
        openTab(title, url);
        $('#userBox').removeClass('open');
    });

    // 品牌标识回到控制台
    $('.brand-link').on('click', function () {
        activateTab(HOME);
    });

    // 修改密码（右上角菜单与 iframe 内页面共用）
    function openPwdDialog() {
        layer.open({
            type: 1,
            title: '修改密码',
            content: $('#pwdLayer').html(),
            area: ['460px', '380px'],
            success: function () {
                form.render(null, 'pwdForm');
            }
        });
        $('#userBox').removeClass('open');
    }

    $('#changePwd').on('click', function (e) {
        e.stopPropagation();
        openPwdDialog();
    });

    // 供学生个人信息等 iframe 页面调用
    window.appChangePassword = openPwdDialog;

    form.on('submit(submitPwd)', function (data) {
        var index = layer.load(2);
        $.post('/profile/password', data.field, function (res) {
            layer.close(index);
            if (res.code === 1) {
                layer.msg(res.msg, {icon: 1}, function () {
                    layer.closeAll();
                    window.location.href = '/logout';
                });
            } else {
                layer.msg(res.msg, {icon: 2});
            }
        }, 'json');
        return false;
    });

    $(document).on('click', '#cancelPwd', function () {
        layer.closeAll();
    });

    /* ==================== 初始化 ==================== */
    // 供 iframe 内页面（控制台快捷入口）调用
    window.appOpenTab = function (url, title) {
        openTab(title || url, url);
    };

    loadMenu();
    activateTab(HOME);
});
