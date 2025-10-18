document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('db-install-form');
    if (!form) {
        return;
    }

    const fields = ['host', 'port', 'database', 'user', 'password'];
    const errorElements = fields.reduce((accumulator, name) => {
        const element = form.querySelector(`[data-error="${name}"]`);
        if (element) {
            accumulator[name] = element;
        }
        return accumulator;
    }, {});

    function showError(name, message) {
        const element = errorElements[name];
        if (!element) {
            return;
        }

        if (message) {
            element.textContent = message;
            element.classList.remove('hidden');
        } else {
            element.textContent = '';
            element.classList.add('hidden');
        }
    }

    form.addEventListener('submit', function (event) {
        let hasError = false;

        fields.forEach(function (name) {
            showError(name, '');
        });

        const host = form.elements['host'].value.trim();
        if (!host) {
            showError('host', '请输入数据库主机地址。');
            hasError = true;
        }

        const portValue = form.elements['port'].value.trim();
        const portNumber = Number(portValue);
        if (!portValue) {
            showError('port', '请输入数据库端口。');
            hasError = true;
        } else if (!/^[0-9]+$/.test(portValue) || Number.isNaN(portNumber) || portNumber < 1 || portNumber > 65535) {
            showError('port', '端口需为 1-65535 之间的数字。');
            hasError = true;
        }

        const database = form.elements['database'].value.trim();
        if (!database) {
            showError('database', '请输入数据库名称。');
            hasError = true;
        }

        const user = form.elements['user'].value.trim();
        if (!user) {
            showError('user', '请输入数据库用户名。');
            hasError = true;
        }

        if (hasError) {
            event.preventDefault();
        }
    });

    const portInput = form.elements['port'];
    portInput.addEventListener('input', function () {
        const sanitized = this.value.replace(/[^0-9]/g, '');
        if (sanitized !== this.value) {
            this.value = sanitized;
        }
    });
});
