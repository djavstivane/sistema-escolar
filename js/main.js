// Sistema de Gestão Escolar - JavaScript Principal
// Escola Secundária Samora Moisés Machel

document.addEventListener("DOMContentLoaded", () => {
  <script src="<?php echo isset($js_path) ? $js_path : '../js/main.js'; ?>"></script>
  // Importar Bootstrap
  var bootstrap = window.bootstrap

  // Inicializar tooltips do Bootstrap
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
  var tooltipList = tooltipTriggerList.map((tooltipTriggerEl) => new bootstrap.Tooltip(tooltipTriggerEl))

  // Inicializar popovers do Bootstrap
  var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
  var popoverList = popoverTriggerList.map((popoverTriggerEl) => new bootstrap.Popover(popoverTriggerEl))

  // Auto-hide alerts após 5 segundos
  setTimeout(() => {
    var alerts = document.querySelectorAll(".alert:not(.alert-permanent)")
    alerts.forEach((alert) => {
      var bsAlert = new bootstrap.Alert(alert)
      bsAlert.close()
    })
  }, 5000)

  // Confirmação para exclusões
  var deleteButtons = document.querySelectorAll(".btn-delete")
  deleteButtons.forEach((button) => {
    button.addEventListener("click", (e) => {
      if (!confirm("Tem certeza que deseja excluir este item? Esta ação não pode ser desfeita.")) {
        e.preventDefault()
      }
    })
  })

  // Validação de formulários
  var forms = document.querySelectorAll(".needs-validation")
  forms.forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add("was-validated")
    })
  })

  // Máscara para telefone
  var phoneInputs = document.querySelectorAll('input[type="tel"]')
  phoneInputs.forEach((input) => {
    input.addEventListener("input", (e) => {
      var value = e.target.value.replace(/\D/g, "")
      var formattedValue = value.replace(/(\d{2})(\d{3})(\d{3})(\d{3})/, "+258 $1 $2 $3 $4")
      if (value.length <= 9) {
        e.target.value = formattedValue
      }
    })
  })

  // Validação de notas (0-20)
  var notaInputs = document.querySelectorAll(".nota-input")
  notaInputs.forEach((input) => {
    input.addEventListener("input", (e) => {
      var value = Number.parseFloat(e.target.value)
      if (value < 0) {
        e.target.value = 0
      } else if (value > 20) {
        e.target.value = 20
      }

      // Calcular automaticamente as médias
      calcularMedias(e.target)
    })

    input.addEventListener("blur", (e) => {
      if (e.target.value !== "") {
        e.target.value = Number.parseFloat(e.target.value).toFixed(1)
      }
    })
  })
})

// Função para calcular médias automaticamente
function calcularMedias(input) {
  var row = input.closest("tr")
  if (!row) return

  var ac1 = Number.parseFloat(row.querySelector(".ac1")?.value) || 0
  var ac2 = Number.parseFloat(row.querySelector(".ac2")?.value) || 0
  var ac3 = Number.parseFloat(row.querySelector(".ac3")?.value) || 0
  var apt = Number.parseFloat(row.querySelector(".apt")?.value) || 0

  // Calcular média das ACs
  var mediaACs = 0
  var countACs = 0
  if (ac1 > 0) {
    mediaACs += ac1
    countACs++
  }
  if (ac2 > 0) {
    mediaACs += ac2
    countACs++
  }
  if (ac3 > 0) {
    mediaACs += ac3
    countACs++
  }

  if (countACs > 0) {
    mediaACs = mediaACs / countACs
    var mediaACsElement = row.querySelector(".media-acs")
    if (mediaACsElement) {
      mediaACsElement.textContent = mediaACs.toFixed(1)
    }

    // Calcular nota de frequência
    if (apt > 0) {
      var notaFrequencia = (mediaACs + apt) / 2
      var notaFrequenciaElement = row.querySelector(".nota-frequencia")
      if (notaFrequenciaElement) {
        notaFrequenciaElement.textContent = notaFrequencia.toFixed(1)
      }

      // Determinar situação
      var situacao = ""
      var situacaoClass = ""
      if (notaFrequencia >= 10) {
        situacao = "Aprovado"
        situacaoClass = "situacao-aprovado"
      } else if (notaFrequencia >= 7) {
        situacao = "Admitido a Exame"
        situacaoClass = "situacao-exame"
      } else {
        situacao = "Reprovado"
        situacaoClass = "situacao-reprovado"
      }

      var situacaoElement = row.querySelector(".situacao")
      if (situacaoElement) {
        situacaoElement.textContent = situacao
        situacaoElement.className = "situacao " + situacaoClass
      }
    }
  }
}

// Função para imprimir relatórios
function imprimirRelatorio() {
  window.print()
}

// Função para exportar para Excel (simulação)
function exportarExcel(tableId, filename) {
  var table = document.getElementById(tableId)
  if (!table) return

  var csv = []
  var rows = table.querySelectorAll("tr")

  for (var i = 0; i < rows.length; i++) {
    var row = [],
      cols = rows[i].querySelectorAll("td, th")

    for (var j = 0; j < cols.length; j++) {
      var cellText = cols[j].innerText.replace(/"/g, '""')
      row.push('"' + cellText + '"')
    }

    csv.push(row.join(","))
  }

  var csvFile = new Blob([csv.join("\n")], { type: "text/csv" })
  var downloadLink = document.createElement("a")
  downloadLink.download = filename + ".csv"
  downloadLink.href = window.URL.createObjectURL(csvFile)
  downloadLink.style.display = "none"
  document.body.appendChild(downloadLink)
  downloadLink.click()
  document.body.removeChild(downloadLink)
}

// Função para busca em tabelas
function filtrarTabela(inputId, tableId) {
  var input = document.getElementById(inputId)
  var table = document.getElementById(tableId)

  if (!input || !table) return

  input.addEventListener("keyup", () => {
    var filter = input.value.toUpperCase()
    var rows = table.getElementsByTagName("tr")

    for (var i = 1; i < rows.length; i++) {
      var row = rows[i]
      var cells = row.getElementsByTagName("td")
      var found = false

      for (var j = 0; j < cells.length; j++) {
        var cell = cells[j]
        if (cell) {
          var textValue = cell.textContent || cell.innerText
          if (textValue.toUpperCase().indexOf(filter) > -1) {
            found = true
            break
          }
        }
      }

      row.style.display = found ? "" : "none"
    }
  })
}

// Função para validar CPF/BI (adaptado para Moçambique)
function validarBI(bi) {
  // Remover espaços e caracteres especiais
  bi = bi.replace(/[^\d]/g, "")

  // Verificar se tem 13 dígitos
  if (bi.length !== 13) return false

  // Verificar se não são todos números iguais
  if (/^(\d)\1+$/.test(bi)) return false

  return true
}

// Função para formatar número de BI
function formatarBI(input) {
  var value = input.value.replace(/\D/g, "")
  var formattedValue = value.replace(/(\d{9})(\d{1})(\d{1})(\d{2})/, "$1$2$3$4")
  input.value = formattedValue
}

// Função para confirmar ações importantes
function confirmarAcao(mensagem, callback) {
  if (confirm(mensagem)) {
    if (typeof callback === "function") {
      callback()
    }
    return true
  }
  return false
}

// Função para mostrar loading
function mostrarLoading(elemento) {
  if (elemento) {
    elemento.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Carregando...'
    elemento.disabled = true
  }
}

// Função para esconder loading
function esconderLoading(elemento, textoOriginal) {
  if (elemento) {
    elemento.innerHTML = textoOriginal
    elemento.disabled = false
  }
}

// Função para validar formulário de notas
function validarFormularioNotas() {
  var notaInputs = document.querySelectorAll(".nota-input")
  var valid = true

  notaInputs.forEach((input) => {
    var value = Number.parseFloat(input.value)
    if (input.value !== "" && (isNaN(value) || value < 0 || value > 20)) {
      input.classList.add("is-invalid")
      valid = false
    } else {
      input.classList.remove("is-invalid")
    }
  })

  return valid
}

// Função para salvar notas via AJAX
function salvarNotas(formData, callback) {
  fetch("salvar_notas.php", {
    method: "POST",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        mostrarAlerta("Notas salvas com sucesso!", "success")
      } else {
        mostrarAlerta("Erro ao salvar notas: " + data.message, "danger")
      }
      if (callback) callback(data)
    })
    .catch((error) => {
      mostrarAlerta("Erro de conexão: " + error.message, "danger")
      if (callback) callback({ success: false, message: error.message })
    })
}

// Função para mostrar alertas dinâmicos
function mostrarAlerta(mensagem, tipo) {
  var alertContainer = document.getElementById("alert-container")
  if (!alertContainer) {
    alertContainer = document.createElement("div")
    alertContainer.id = "alert-container"
    alertContainer.style.position = "fixed"
    alertContainer.style.top = "20px"
    alertContainer.style.right = "20px"
    alertContainer.style.zIndex = "9999"
    document.body.appendChild(alertContainer)
  }

  var alert = document.createElement("div")
  alert.className = `alert alert-${tipo} alert-dismissible fade show`
  alert.innerHTML = `
        ${mensagem}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `

  alertContainer.appendChild(alert)

  // Auto-remover após 5 segundos
  setTimeout(() => {
    if (alert.parentNode) {
      alert.parentNode.removeChild(alert)
    }
  }, 5000)
}
