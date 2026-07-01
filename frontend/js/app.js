document.addEventListener('DOMContentLoaded', () => {
    const viewAuth = document.getElementById('view-auth');
    const viewDashboard = document.getElementById('view-dashboard');
    const viewTemplates = document.getElementById('view-templates');
    const viewAbout = document.getElementById('view-about');
    const viewEditTemplate = document.getElementById('view-edit-template');
    const viewAdmin = document.getElementById('view-admin');
    const mainNav = document.getElementById('mainNav');
    const authMessage = document.getElementById('authMessage');
    const userNameDisplay = document.getElementById('userNameDisplay');
    const headerUserName = document.getElementById('headerUserName');

    const btnNavMain = document.getElementById('btnNavMain');
    const btnNavTemplates = document.getElementById('btnNavTemplates');
    const btnNavAbout = document.getElementById('btnNavAbout');
    const adminBtn = document.getElementById('btnAdminPanel');
    const btnExportCsv = document.getElementById('btnExportCsv');
    const btnExportJson = document.getElementById('btnExportJson');

    const registerForm = document.getElementById('registerForm');
    const loginForm = document.getElementById('loginForm');
    const btnLogout = document.getElementById('btnLogout');

    const templateForm = document.getElementById('templateForm');
    const csvUploadForm = document.getElementById('csvUploadForm');
    const responseBox = document.getElementById('apiResponse');

    const listaTemplates = document.getElementById('templatesList');
    const btnSaveEdit = document.getElementById('btnSaveEdit');
    const ownTemplatesList = document.getElementById('ownTemplatesList');
    const otherTemplatesList = document.getElementById('otherTemplatesList');
    const templatesTotalCount = document.getElementById('templatesTotalCount');
    const ownTemplatesCount = document.getElementById('ownTemplatesCount');
    const otherTemplatesCount = document.getElementById('otherTemplatesCount');

    const adminUsersList = document.getElementById('adminUsersList');
    const adminTemplatesList = document.getElementById('adminTemplatesList');
    const usersCount = document.getElementById('usersCount');
    const templatesCount = document.getElementById('templatesCount');
    const adminUsersFilter = document.getElementById('adminUsersFilter');
    const adminTemplatesFilter = document.getElementById('adminTemplatesFilter');
    const templatePreviewModal = document.getElementById('templatePreviewModal');
    const templatePreviewTitle = document.getElementById('templatePreviewTitle');
    const templatePreviewContent = document.getElementById('templatePreviewContent');
    const closeTemplatePreview = document.getElementById('closeTemplatePreview');

    let adminUsersData = [];
    let adminTemplatesData = [];
    let ownTemplatesData = [];
    let otherTemplatesData = [];

    const getCurrentRole = () => {
        return localStorage.getItem('role');
    };

    const getCurrentUserId = () => {
        const token = localStorage.getItem('jwt_token');
        if (!token) return null;

        const payload = decodeJwtSafely(token);
        if (!payload) return null;
        if (!payload.data) return null;
        return payload.data.id;
    };

    const renderTemplates = (listElement, templatesData) => {
        if (!listElement) return;

        const currentRole = getCurrentRole();
        let actionLabel = 'Editează';
        let actionClass = 'btn-edit';

        if (listElement === otherTemplatesList && currentRole !== 'admin') {
            actionLabel = 'Vizualizare';
            actionClass = 'btn-view-template';
        }

        listElement.innerHTML = '';
        templatesData.forEach(template => {
            const li = document.createElement('li');
            li.classList.add('template-card-item');
            li.innerHTML = `
            <div class="template-info">
                <h4>${template.name}</h4>
                <span>${template.description || ''}</span>
            </div>
            <div class="template-actions">
                <button class="btn ${actionClass}" data-id="${template.id}">${actionLabel}</button>
                <div class="export-actions">
                    <button type="button" class="btn btn-file-pick btn-export-csv" data-id="${template.id}">Export CSV</button>
                    <button type="button" class="btn btn-file-pick btn-export-json" data-id="${template.id}">Export JSON</button>
                </div>
            </div>
            `;
            listElement.appendChild(li);
        });
    };

    const openTemplatePreview = async (templateId) => {
        const token = localStorage.getItem('jwt_token');

        try {
            const response = await fetch(`http://localhost/dog_project/api/documents/${templateId}`, {
                method: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + token
                }
            });

            const result = await response.json();
            if (response.ok && result.data) {
                if (templatePreviewTitle) {
                    templatePreviewTitle.textContent = result.data.name || 'Previzualizare macheta';
                }
                if (templatePreviewContent) {
                    templatePreviewContent.textContent = result.data.content || '';
                }
                if (templatePreviewModal) {
                    templatePreviewModal.classList.remove('d-none');
                    templatePreviewModal.setAttribute('aria-hidden', 'false');
                }
            }
        } catch (error) {
            console.error('Eroare la incarcarea machetei pentru preview:', error);
        }
    };

    const renderAdminUsersList = () => {
        if (!adminUsersList) return;

        const filterText = (adminUsersFilter?.value || '').trim().toLowerCase();
        const filteredUsers = adminUsersData.filter((user) => {
            const email = (user.email || '').toLowerCase();
            const role = (user.role || '').toLowerCase();
            return email.includes(filterText) || role.includes(filterText);
        });

        adminUsersList.innerHTML = '';
        filteredUsers.forEach(user => {
            const li = document.createElement('li');
            li.className = 'template-card-item';
            li.innerHTML = `
            <div class="template-info">
                <h4 class="user-email-display"></h4>
                <span>Rol: <strong>${user.role === 'admin' ? 'Admin' : 'User'}</strong></span>
            </div>
            <div class="template-actions">
                <button class="btn btn-danger btn-delete-user" data-id="${user.id}" ${user.role === 'admin' ? 'disabled' : ''}>
                    Șterge user
                </button>
            </div>
            `;
            li.querySelector('.user-email-display').textContent = user.email;
            adminUsersList.appendChild(li);
        });
    };

    const renderAdminTemplatesList = () => {
        if (!adminTemplatesList) return;

        const filterText = (adminTemplatesFilter?.value || '').trim().toLowerCase();
        const filteredTemplates = adminTemplatesData.filter((template) => {
            const name = (template.name || '').toLowerCase();
            const description = (template.description || '').toLowerCase();
            return name.includes(filterText) || description.includes(filterText);
        });

        adminTemplatesList.innerHTML = '';
        filteredTemplates.forEach(template => {
            const li = document.createElement('li');
            li.classList.add('template-card-item');
            li.innerHTML = `
            <div class="template-info">
                <h4>${template.name}</h4>
                <span>${template.description || ''}</span>
            </div>
            <div class="template-actions admin-template-actions">
                <button class="btn btn-view btn-view-template" data-id="${template.id}">Vizualizare</button>
                <button class="btn btn-danger btn-delete-template" data-id="${template.id}">Șterge</button>
            </div>
            `;
            adminTemplatesList.appendChild(li);
        });
    };

    const renderOwnTemplatesList = () => renderTemplates(ownTemplatesList, ownTemplatesData);
    const renderOtherTemplatesList = () => renderTemplates(otherTemplatesList, otherTemplatesData);

    const showMessage = (msg, isError = false) => {
        authMessage.textContent = msg;
        authMessage.classList.remove('msg-success', 'msg-error', 'd-none');
        authMessage.classList.add(isError ? 'msg-error' : 'msg-success');
        
        setTimeout(() => {
            authMessage.classList.add('d-none');
        }, 5000);
    };

    const loadTemplatesToSelect = async () => {
        const selectMenu = document.getElementById('csvTemplateSelect');
        if(!selectMenu) return;

        const token = localStorage.getItem('jwt_token');
        try {
            const response = await fetch('http://localhost/dog_project/api/documents', {
                method: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Accept': 'application/json; charset=UTF-8'
                }
            });

            const result = await response.json();
            if(response.ok && result.data) {
                selectMenu.innerHTML = '<option value="" disabled selected>-- Selectează o machetă --</option>';
                result.data.forEach(template => {
                    const option = document.createElement('option');
                    option.value = template.name;
                    option.textContent = template.name;
                    option.setAttribute('data-headers', template.headers || 'Nu sunt specificate headere speciale');
                    selectMenu.appendChild(option);
                });
            } else {
                selectMenu.innerHTML = '<option value="">Eroare la incarcarea machetelor</option>';
            }
        } catch (error) {
            console.error('Error loading templates:', error);
        }
    };

    const selectMenu = document.getElementById('csvTemplateSelect');
    if(selectMenu) {
        selectMenu.addEventListener('change', (e) => {
            const selectedOption = e.target.options[e.target.selectedIndex];
            const headers = selectedOption.getAttribute('data-headers');

            const reqBox = document.getElementById('templateRequirements');
            const listSpan = document.getElementById('requiredHeadersList');
            const csvTextInput = document.getElementById('csvTextInput'); 

            if(headers && headers !== 'Nu sunt specificate headere speciale' && headers.trim() !== ''){
                reqBox.classList.remove('d-none');
                listSpan.textContent = headers;
                if (csvTextInput) {
                    csvTextInput.placeholder = `Lipește sau scrie conținutul CSV / JSON aici...\n`;
                }
            } else {
                reqBox.classList.add('d-none');
                if (csvTextInput) {
                    csvTextInput.placeholder = "Macheta selectată nu necesită variabile specifice.\nIntrodu direct un număr (ex: 5) pentru a genera numărul dorit de documente simulate unice.";
                }
            }
        });
    }

    const redirectLogin = () => {
        viewAuth.classList.remove('d-none');
        viewDashboard.classList.add('d-none');
        viewTemplates.classList.add('d-none');
        viewAbout.classList.add('d-none');
        viewAdmin.classList.add('d-none');
        viewEditTemplate.classList.add('d-none');
    };

    const checkAuthState = () => {
        return localStorage.getItem('jwt_token') !== null;
    };

    const decodeJwtSafely = (token) => {
        try {
            const base64Url = token.split('.')[1];
            const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
            const jsonPayload = decodeURIComponent(window.atob(base64).split('').map(function(c) {
                return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
            }).join(''));
            return JSON.parse(jsonPayload);
        } catch (e) {
            return null;
        }
    };

    const checkAdminUI = () => {
        const role = localStorage.getItem('role');
        if (adminBtn) {
            if (role === 'admin') {
                adminBtn.classList.remove('d-none');
            } else {
                adminBtn.classList.add('d-none');
            }
        }
    };

    const showDashboard = () => {
        if (checkAuthState()) {
            navigateTo(viewDashboard);

            const token = localStorage.getItem('jwt_token');
            let resolvedName = null;
            
            const payload = decodeJwtSafely(token);
            if (payload) {
                resolvedName = (payload.data && (payload.data.username || payload.data.name)) || payload.name || payload.username || null;
            }

            userNameDisplay.textContent = resolvedName || 'Membru DoG';
            if (headerUserName) headerUserName.textContent = 'Cont';

            loadTemplatesToSelect();
        } else {
            redirectLogin();
        }
    };

    if (adminBtn) {
        adminBtn.addEventListener('click', (e) => {
            e.preventDefault();
            document.getElementById('acctToggle').checked = false;
            navigateTo(viewAdmin);
            loadAdminUsers();
            loadAdminTemplates();
        });
    }

    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const data = {
                username: document.getElementById('regUsername').value,
                email: document.getElementById('regEmail').value,
                password: document.getElementById('regPassword').value
            };

            const confirmPassword = document.getElementById('regConfirmPassword').value;
            if (data.password !== confirmPassword) {
                showMessage("Parolele nu se potrivesc.", true);
                return;
            }

            try {
                const response = await fetch('http://localhost/dog_project/api/auth/register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json; charset=UTF-8' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (response.ok || response.status === 201) {
                    showMessage(result.message);
                    registerForm.reset();
                } else {
                    showMessage(result.message, true);
                }
            } catch (error) {
                showMessage('Eroare de retea. Backend-ul este pornit?', true);
            }
        });
    }

    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const data = {
                email: document.getElementById('loginEmail').value,
                password: document.getElementById('loginPassword').value
            };

            try {
                const response = await fetch('http://localhost/dog_project/api/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json; charset=UTF-8' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (response.ok) {
                    localStorage.setItem('jwt_token', result.token);
                    localStorage.setItem('role', result.role);
                    loginForm.reset();
                    checkAdminUI();
                    showDashboard();
                } else {
                    showMessage(result.message, true);
                }
            } catch (error) {
                showMessage('Eroare de retea.', true);
            }
        });
    }

    if (btnLogout) {
        btnLogout.addEventListener('click', () => {
            localStorage.removeItem('jwt_token');
            localStorage.removeItem('role');
            document.getElementById('acctToggle').checked = false;
            checkAdminUI();
            redirectLogin();
        });
    }

    const tplFileBtn = document.getElementById('tplFileBtn');
    const tplFileInput = document.getElementById('tplFileInput');
    const tplContent = document.getElementById('tplContent');

    if (tplFileBtn && tplFileInput && tplContent) {
        tplFileBtn.addEventListener('click', () => tplFileInput.click());

        tplFileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                tplContent.value = ev.target.result;
                tplFileBtn.textContent = `📄 ${file.name}`;
            };
            reader.readAsText(file, 'UTF-8');
        });
    }

    const csvFileBtn = document.getElementById('csvFileBtn');
    const csvFileInput = document.getElementById('csvFile');
    const csvTextInputElement = document.getElementById('csvTextInput');

    if (csvFileBtn && csvFileInput) {
        csvFileBtn.addEventListener('click', () => csvFileInput.click());

        csvFileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (ev) => {
                if (csvTextInputElement) {
                    csvTextInputElement.value = ev.target.result;
                }
                csvFileBtn.textContent = `📄 ${file.name}`;
            };
            reader.readAsText(file, 'UTF-8');
        });
    }

    if (templateForm) {
        templateForm.addEventListener('submit', async (event) => {
            event.preventDefault(); 

            const templateName = document.getElementById('tplName').value;
            const templateContent = document.getElementById('tplContent').value;
            const templateDescription = document.getElementById('tplDesc').value;

            responseBox.classList.remove('d-none');
            responseBox.style.display = 'block';
            responseBox.style.color = '#333';
            responseBox.textContent = 'Se trimite catre baza de date...';
            
            const token = localStorage.getItem('jwt_token');

            try {
                const response = await fetch('http://localhost/dog_project/api/documents', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json; charset=UTF-8',
                        'Authorization': 'Bearer ' + token
                    },
                    body: JSON.stringify({
                        name: templateName,
                        content: templateContent,
                        description: templateDescription
                    })
                });
                
                const jsonResponse = await response.json(); 
                
                if (response.ok || response.status === 201) {
                    responseBox.style.color = 'green';
                    responseBox.textContent = `Succes: ${jsonResponse.message}`;
                    templateForm.reset();
                    if (tplFileBtn) tplFileBtn.textContent = 'Alege fișier';
                    loadTemplatesToSelect();
                } else {
                    responseBox.style.color = 'red';
                    responseBox.textContent = `Eroare: ${jsonResponse.message}`;
                }
                
            } catch (error) {
                console.error("Eroare prinsa in catch:", error);
                responseBox.style.color = 'red';
                responseBox.textContent = 'Eroare de conexiune. Verifica consola pentru detalii.';
            }
        });
    }

    if(csvUploadForm) {
        csvUploadForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const fileInput = document.getElementById('csvFile');
            const csvTextInput = document.getElementById('csvTextInput');
            const selectMenu = document.getElementById('csvTemplateSelect');

            if (csvTextInput && csvTextInput.value.trim()) {

                let text = csvTextInput.value.trim();
                
                if (!isNaN(text) && Number.isInteger(Number(text)) && Number(text) > 0) {
                    const count = parseInt(text, 10);
                    
                    let builtCsv = "id_dummy\n";
                    for (let i = 0; i < count; i++) {
                        builtCsv += `${i + 1}\n`;
                    }
                    text = builtCsv; 
                }

                const file = new File([new Blob([text], { type: 'text/csv' })], 'date.csv', { type: 'text/csv' });
                const dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;
            }

            if(fileInput.files.length === 0) {
                alert('Te rog selecteaza un fisier CSV sau scrie continutul CSV.');
                return;
            }

            if(!selectMenu.value) {
                alert('Te rog selecteaza o macheta pentru a procesa CSV-ul.');
                return;
            }

            responseBox.classList.remove('d-none');
            responseBox.style.display = 'block';
            responseBox.style.color = '#333';
            responseBox.textContent = 'Se incarca fisierul si se proceseaza fisierul CSV...';

            const formData = new FormData();
            formData.append('csv_file', fileInput.files[0]);
            formData.append('template_name', selectMenu.value); 

            const token = localStorage.getItem('jwt_token');

            try {
                const response = await fetch('http://localhost/dog_project/api/data/upload-csv', {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + token
                    },
                    body: formData
                });

                if(response.ok) {
                    const blob = await response.blob();

                    const downloadUrl = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = downloadUrl;
                    a.download = "documente_generate.zip"; 
                    document.body.appendChild(a);
                    
                    a.click();
                    a.remove();
                    window.URL.revokeObjectURL(downloadUrl); 
                    responseBox.style.color = 'green';
                    responseBox.textContent = `Succes: Datele din CSV au fost procesate, iar arhiva ZIP a fost descărcată!`;
                    
                    csvUploadForm.reset();
                    if (csvFileBtn) csvFileBtn.textContent = 'Alege fișier CSV / JSON';
                    if (csvTextInput) csvTextInput.value = '';

                    const reqBox = document.getElementById('templateRequirements');
                    if(reqBox) reqBox.classList.add('d-none');
                } else {
                    const jsonResponse = await response.json();
                    responseBox.style.color = 'red';
                    responseBox.textContent = `Eroare server (${response.status}): ${jsonResponse.message}`;
                }
            } catch(error) {
                console.error("Eroare trimitere CSV:", error);
                responseBox.style.color = 'red';
                responseBox.textContent = 'Eroare de conexiune. Asigură-te că ești logat și că serverul funcționează.';
            }
        });
    }

    const navigateTo = (viewToShow) => {
        if (!checkAuthState()) {
            redirectLogin();
            return;
        }

        viewDashboard.classList.add('d-none');
        viewTemplates.classList.add('d-none');
        viewAbout.classList.add('d-none');
        viewAuth.classList.add('d-none');
        viewEditTemplate.classList.add('d-none');
        viewAdmin.classList.add('d-none');

        viewToShow.classList.remove('d-none');
    };

    if (btnNavMain) {
        btnNavMain.addEventListener('click', () => {
            navigateTo(viewDashboard);
        });
    }
    
    if (btnNavTemplates) {
        btnNavTemplates.addEventListener('click', async () => {
            navigateTo(viewTemplates);
            const token = localStorage.getItem('jwt_token');
            try {
                const response = await fetch('http://localhost/dog_project/api/documents', {
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + token
                    }
                });

                const result = await response.json();
                if (response.ok) {
                    if (result.data) {
                        const currentUserId = getCurrentUserId();
                        const templates = result.data;

                        ownTemplatesData = [];
                        otherTemplatesData = [];

                        if (templatesTotalCount) {
                            templatesTotalCount.textContent = templates.length;
                        }

                        for (let i = 0; i < templates.length; i++) {
                            if (String(templates[i].user_id) === String(currentUserId)) {
                                ownTemplatesData.push(templates[i]);
                            } else {
                                otherTemplatesData.push(templates[i]);
                            }
                        }
                        
                        if (ownTemplatesCount) {
                            ownTemplatesCount.textContent = ownTemplatesData.length;
                        }

                        if (otherTemplatesCount) {
                            otherTemplatesCount.textContent = otherTemplatesData.length;
                        }

                        renderOwnTemplatesList();
                        renderOtherTemplatesList();
                    }
                }
            } catch (error) {
                console.error('Error loading templates:', error);
            }
        });
    }

    if (btnNavAbout) {
    btnNavAbout.addEventListener('click', () => {
        navigateTo(viewAbout);

        if (viewAbout.dataset.loaded) return;

        viewAbout.style.padding = '0';
        viewAbout.style.margin = '0';

        const iframe = document.createElement('iframe');
        iframe.src = '/dog_project/frontend/documentatie.html';
        iframe.setAttribute('sandbox', 'allow-same-origin allow-scripts');
        iframe.style.cssText = 'width:100%; height:calc(100vh - 60px); border:none; display:block; overflow-y:auto;';
        iframe.title = 'Documentație DoG';

        viewAbout.innerHTML = '';
        viewAbout.appendChild(iframe);
        viewAbout.dataset.loaded = 'true';
    });
}

const handleSingleExport = (templateId, format) => {
        const token = localStorage.getItem('jwt_token');
        if (!token) return;

        fetch(`http://localhost/dog_project/api/documents/export?format=${format}&id=${templateId}`, {
            method: 'GET',
            headers: {
                'Authorization': 'Bearer ' + token
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Export eșuat');
            return response.blob();
        })
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `templates_export.${format}`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(url);
        })
        .catch(err => {
            console.error('Eroare export:', err);
            alert('Eroare la export. Încearcă din nou.');
        });
    };


    if (ownTemplatesList) {
        ownTemplatesList.addEventListener('click', async (event) => {
            if (event.target.classList.contains('btn-edit')) {
                const templateId = event.target.dataset.id;
                const token = localStorage.getItem('jwt_token');

                try {
                    const response = await fetch(`http://localhost/dog_project/api/documents/${templateId}`, {
                        method: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + token
                        }
                    });
                    const result = await response.json();
                    
                    if (response.ok && result.data) {
                        const inputName = document.getElementById('editTemplateName');
                        const inputCode = document.getElementById('editTemplateContent');
                        if (inputName && inputCode && btnSaveEdit) {
                            inputName.value = result.data.name;
                            inputCode.value = result.data.content;
                            btnSaveEdit.dataset.id = templateId;
                        }
                        navigateTo(viewEditTemplate);
                    }
                } catch (error) {
                    console.error('Eroare la un singur template:', error);
                }
            }
            if (event.target.classList.contains('btn-export-csv')) {
                const templateId = event.target.dataset.id;
                handleSingleExport(templateId, 'csv');
                return;
            }

            if (event.target.classList.contains('btn-export-json')) {
                const templateId = event.target.dataset.id;
                handleSingleExport(templateId, 'json');
                return;
            }
        });
    }

    if (otherTemplatesList) {
        otherTemplatesList.addEventListener('click', async (event) => {
            if (event.target.classList.contains('btn-edit')) {
                const templateId = event.target.dataset.id;
                const token = localStorage.getItem('jwt_token');

                try {
                    const response = await fetch(`http://localhost/dog_project/api/documents/${templateId}`, {
                        method: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + token
                        }
                    });
                    const result = await response.json();

                    if (response.ok && result.data) {
                        const inputName = document.getElementById('editTemplateName');
                        const inputCode = document.getElementById('editTemplateContent');
                        if (inputName && inputCode && btnSaveEdit) {
                            inputName.value = result.data.name;
                            inputCode.value = result.data.content;
                            btnSaveEdit.dataset.id = templateId;
                        }
                        navigateTo(viewEditTemplate);
                    }
                } catch (error) {
                    console.error('Eroare la un singur template:', error);
                }
            }

            if (event.target.classList.contains('btn-view-template')) {
                const templateId = event.target.dataset.id;
                openTemplatePreview(templateId);
            }

            if (event.target.classList.contains('btn-export-csv')) {
                const templateId = event.target.dataset.id;
                handleSingleExport(templateId, 'csv');
                return;
            }

            if (event.target.classList.contains('btn-export-json')) {
                const templateId = event.target.dataset.id;
                handleSingleExport(templateId, 'json');
                return;
            }
        });
    }

    if (btnSaveEdit) {
        btnSaveEdit.addEventListener('click', async (event) => {
            const templateId = event.target.dataset.id;
            const newName = document.getElementById('editTemplateName').value;
            const newContent = document.getElementById('editTemplateContent').value;
            const token = localStorage.getItem('jwt_token');

            try {
                const response = await fetch(`http://localhost/dog_project/api/documents/${templateId}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + token
                    },
                    body: JSON.stringify({
                        name: newName,
                        content: newContent
                    })
                });

                if (response.ok) {
                    document.getElementById('btnNavTemplates').click();
                }
            } catch (error) {
                console.error('Eroare la salvarea template-ului editat:', error);
            }
        });
    }

    const loadAdminUsers = async () => {
        try {
            const response = await fetch('http://localhost/dog_project/api/admin/users', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer ' + localStorage.getItem('jwt_token')
                }
            });
            const result = await response.json();
            if (response.ok && result.data) {
                adminUsersData = result.data;
                if (usersCount) {
                    usersCount.textContent = adminUsersData.length;
                }
                renderAdminUsersList();
            }
        } catch (error) {
            console.error('Eroare la incarcarea utilizatorilor:', error);
        }
    };

    const loadAdminTemplates = async () => {
        const token = localStorage.getItem('jwt_token');
        try {
            const response = await fetch('http://localhost/dog_project/api/documents', {
                method: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + token
                }
            });

            const result = await response.json();
            if(response.ok && result.data) {
                adminTemplatesData = result.data;
                if (templatesCount) {
                    templatesCount.textContent = adminTemplatesData.length;
                }
                renderAdminTemplatesList();
            }
        } catch (error) {
            console.error('Eroare la incarcarea template-urilor: ', error);
        }
    };

    if (adminUsersList) {
        adminUsersList.addEventListener('click', async (event) => {
            if (event.target.classList.contains('btn-delete-user')) {
                const userId = event.target.dataset.id;
                const token = localStorage.getItem('jwt_token');
                try {
                    const response = await fetch(`http://localhost/dog_project/api/admin/users/${userId}`, {
                        method: 'DELETE',
                        headers: {
                            'Authorization': 'Bearer ' + token
                        }
                    });

                    const result = await response.json();
                    if (response.ok) {
                        loadAdminUsers();
                    } else {
                        alert('Eroare la stergere');
                    }
                } catch (error) {
                    console.error('Eroare la stergerea utilizatorului:', error);
                }
            }
        });
    }

    if (adminTemplatesList) {
        adminTemplatesList.addEventListener('click', async (event) => {
            if (event.target.classList.contains('btn-view-template')) {
                const templateId = event.target.dataset.id;
                openTemplatePreview(templateId);
                return;
            }

            if (event.target.classList.contains('btn-delete-template')) {
                const templateId = event.target.dataset.id;
                const token = localStorage.getItem('jwt_token');

                try {
                    const response = await fetch(`http://localhost/dog_project/api/documents/${templateId}`, {
                        method: 'DELETE',
                        headers: {
                            'Authorization': 'Bearer ' + token
                        }
                    });
                    const raw = await response.text();
                    console.log('RAW RESPONSE:', raw);

                    if (response.ok) {
                        loadAdminTemplates();
                    } else {
                        const result = await response.json();
                        alert('Eroare la stergere: ' + result.message);
                    }
                } catch (error) {
                    console.error('Eroare la apelul de stergere a machetei:', error);
                }
            }
        });
    }

    const closePreviewModal = () => {
        if (!templatePreviewModal) return;
        templatePreviewModal.classList.add('d-none');
        templatePreviewModal.setAttribute('aria-hidden', 'true');
    };

    if (closeTemplatePreview) {
        closeTemplatePreview.addEventListener('click', closePreviewModal);
    }

    if (templatePreviewModal) {
        templatePreviewModal.addEventListener('click', (event) => {
            if (event.target && event.target.hasAttribute('data-close-modal')) {
                closePreviewModal();
            }
        });
    }

    if (adminUsersFilter) {
        adminUsersFilter.addEventListener('input', renderAdminUsersList);
    }

    if (adminTemplatesFilter) {
        adminTemplatesFilter.addEventListener('input', renderAdminTemplatesList);
    }

    document.querySelectorAll('.side-drawer .tab-link').forEach(button => {
        button.addEventListener('click', () => {
            const navToggle = document.getElementById('navToggle');
            if (navToggle) navToggle.checked = false;
        });
    });

    csvFileInput.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (ev) => {
            if (csvTextInputElement) {
                csvTextInputElement.value = ev.target.result;
            }
            csvFileBtn.textContent = `${file.name}`;
        };
        reader.readAsText(file, 'UTF-8');
    });

    checkAdminUI();
    showDashboard();
});