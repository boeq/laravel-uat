<script @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
    (() => {
        // Livewire's wire:navigate runs inline scripts again on every visit.
        if (window.uatBubble) {
            return
        }

        window.uatBubble = true

        const openKey = 'uat-bubble-open'
        const positionKey = 'uat-bubble-position'
        const bubble = () => document.getElementById('uat-bubble')

        const stored = (key) => {
            try {
                return JSON.parse(window.localStorage.getItem(key))
            } catch {
                return null
            }
        }

        const store = (key, value) => {
            try {
                window.localStorage.setItem(key, JSON.stringify(value))
            } catch {
                // Storage can be blocked, the bubble then forgets its state on every page load.
            }
        }

        const isOpen = () => stored(openKey) === true

        // The position counts from the nearest corner, so the panel opens towards the middle of the page.
        const anchor = (position) => {
            const controls = bubble().querySelector('[data-uat-controls]')
            const panel = bubble().querySelector('[data-uat-panel]')
            const { clientWidth: width, clientHeight: height } = document.documentElement

            const x = Math.max(0, Math.min(position.x, width - controls.offsetWidth))
            const y = Math.max(0, Math.min(position.y, height - controls.offsetHeight))

            // Styles set through the CSSOM work under a strict CSP, a style attribute does not.
            Object.assign(bubble().style, {
                margin: '0',
                left: position.horizontal === 'left' ? `${x}px` : 'auto',
                right: position.horizontal === 'right' ? `${x}px` : 'auto',
                top: position.vertical === 'top' ? `${y}px` : 'auto',
                bottom: position.vertical === 'bottom' ? `${y}px` : 'auto',
                flexDirection: position.vertical === 'top' ? 'column-reverse' : 'column',
                alignItems: position.horizontal === 'left' ? 'flex-start' : 'flex-end',
            })

            panel.style.maxWidth = `${width - x - 16}px`
            panel.style.maxHeight = `min(75vh, ${height - y - controls.offsetHeight - 28}px)`
        }

        const place = () => {
            const position = stored(positionKey)

            if (bubble()?.hasAttribute('data-uat-draggable') && position) {
                anchor(position)
            }
        }

        const show = (open) => {
            if (! bubble()) {
                return
            }

            bubble().querySelector('[data-uat-panel]').hidden = ! open
            bubble().querySelector('[data-uat-toggle]').setAttribute('aria-expanded', String(open))
            place()
        }

        const report = (message) => {
            const element = bubble().querySelector('[data-uat-message]')

            element.textContent = message
            element.hidden = false
        }

        const request = async (url, options = {}) => {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                ...options,
            })

            if ([401, 404, 419].includes(response.status)) {
                bubble().remove()

                return
            }

            if (response.status === 403) {
                return request(bubble().dataset.uatUrl)
            }

            if (response.status === 422) {
                const body = await response.json()

                return report(body.message)
            }

            if (! response.ok) {
                return report(bubble().dataset.uatError)
            }

            bubble().innerHTML = await response.text()
            show(true)
        }

        const submit = async (form, submitter) => {
            if (bubble().getAttribute('aria-busy') === 'true') {
                return
            }

            const data = new FormData(form, submitter)
            const url = new URL(form.action)

            bubble().setAttribute('aria-busy', 'true')

            try {
                if (form.method === 'get') {
                    url.search = new URLSearchParams(data).toString()

                    await request(url)
                } else {
                    data.set('page_url', window.location.href)
                    data.set('viewport_width', window.innerWidth)
                    data.set('viewport_height', window.innerHeight)

                    await request(url, { method: 'POST', body: data })
                }
            } catch {
                report(bubble().dataset.uatError)
            } finally {
                bubble()?.removeAttribute('aria-busy')
            }
        }

        document.addEventListener('submit', (event) => {
            if (! event.target.closest('#uat-bubble')) {
                return
            }

            event.preventDefault()
            submit(event.target, event.submitter)
        })

        let drag = null
        let dropped = false

        document.addEventListener('pointerdown', (event) => {
            const handle = event.target.closest('#uat-bubble[data-uat-draggable] [data-uat-toggle]')

            if (! handle || ! event.isPrimary || event.button !== 0) {
                return
            }

            const { left, top, width, height } = handle.closest('[data-uat-controls]').getBoundingClientRect()

            drag = { handle, pointerId: event.pointerId, pointerX: event.clientX, pointerY: event.clientY, left, top, width, height, position: null }
        })

        document.addEventListener('pointermove', (event) => {
            if (event.pointerId !== drag?.pointerId) {
                return
            }

            const deltaX = event.clientX - drag.pointerX
            const deltaY = event.clientY - drag.pointerY

            // A shaking hand still clicks.
            if (! drag.position && Math.hypot(deltaX, deltaY) < 5) {
                return
            }

            if (! drag.position) {
                drag.handle.setPointerCapture(event.pointerId)
                drag.handle.style.cursor = 'grabbing'
            }

            const { clientWidth: width, clientHeight: height } = document.documentElement
            const left = Math.max(0, Math.min(drag.left + deltaX, width - drag.width))
            const top = Math.max(0, Math.min(drag.top + deltaY, height - drag.height))
            const horizontal = left + drag.width / 2 > width / 2 ? 'right' : 'left'
            const vertical = top + drag.height / 2 > height / 2 ? 'bottom' : 'top'

            drag.position = {
                horizontal,
                vertical,
                x: horizontal === 'right' ? width - left - drag.width : left,
                y: vertical === 'bottom' ? height - top - drag.height : top,
            }

            anchor(drag.position)
        })

        const drop = () => {
            if (drag?.position) {
                store(positionKey, drag.position)
                drag.handle.style.cursor = ''

                // The click that ends a drag must not open or close the panel.
                dropped = true
                setTimeout(() => dropped = false)
            }

            drag = null
        }

        document.addEventListener('pointerup', drop)
        document.addEventListener('pointercancel', drop)
        window.addEventListener('resize', place)

        document.addEventListener('click', (event) => {
            if (dropped) {
                return
            }

            if (event.target.closest('#uat-bubble [data-uat-toggle]')) {
                store(openKey, ! isOpen())
                show(isOpen())
            }

            if (event.target.closest('#uat-bubble [data-uat-hide]')) {
                bubble().remove()
            }
        })

        document.addEventListener('input', (event) => {
            if (! event.target.matches('#uat-bubble [data-uat-search]')) {
                return
            }

            const term = event.target.value.toLowerCase()

            bubble().querySelectorAll('[data-uat-scenario]').forEach((scenario) => {
                scenario.hidden = ! scenario.textContent.toLowerCase().includes(term)
            })
        })

        document.addEventListener('livewire:navigated', () => show(isOpen()))

        show(isOpen())
    })()
</script>
