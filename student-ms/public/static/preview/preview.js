(function () {
    var pwd = document.getElementById('password');
    var toggle = document.getElementById('pwdToggle');
    if (toggle && pwd) {
        toggle.addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            toggle.textContent = show ? '隐藏' : '显示';
        });
    }

    var form = document.getElementById('loginForm');
    var msg = document.getElementById('formMsg');
    if (!form) { return; }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (msg) { msg.textContent = ''; }

        var body = new URLSearchParams(new FormData(form));
        fetch('/login/do', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
            body: body
        }).then(function (r) {
            return r.json();
        }).then(function (res) {
            if (res.code === 1) {
                window.location.href = res.url;
            } else if (msg) {
                msg.textContent = res.msg || '登录失败';
            } else {
                alert(res.msg || '登录失败');
            }
        }).catch(function () {
            if (msg) { msg.textContent = '请求失败，请检查服务是否正常'; }
            else { alert('请求失败，请检查服务是否正常'); }
        });
    });
})();
