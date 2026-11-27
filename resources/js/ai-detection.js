// MIT. The Alpine component of AiDetectionEntry; the marks logic in ./core is copied from @assetfeed/ai-detector-core (https://github.com/assetfeed/ai-detector-plugins).
import { collectBlocks, marksFor } from './core/marks.js'
import { layerCss, MarkPainter } from './core/layer.js'
import { plainTextToHtml, sanitizeHtml } from './sanitize.js'
import { MARKS_VIEWS, readView, writeView } from './view.js'

const STYLE_ID = 'fi-aid-layer-style'

// The core names its strings in English; they are looked up in the entry's translations.
const CORE_STRINGS = {
    'Likely AI': 'likely_ai',
    'Likely human': 'likely_human',
    Unsure: 'unsure',
    '1 word': 'one_word',
    '{0} words': 'words',
    'AI {0}%': 'share_ai',
    'Human {0}%': 'share_human',
}

const isDark = () => document.documentElement.classList.contains('dark')

// The layer's rules go into the page once; they change with the theme.
function paintLayerStyle() {
    let style = document.getElementById(STYLE_ID)

    if (!style) {
        style = document.createElement('style')
        style.id = STYLE_ID
        document.head.appendChild(style)
    }

    style.textContent = layerCss(isDark())
}

export default function aiDetection({ key, value, plain, state, labels }) {
    // Nodes and the painter stay out of Alpine's reactive proxy.
    let painter = null
    let flagged = []
    let cursor = -1
    let themeWatch = null

    const fill = (text, replacements) => Object.entries(replacements || {}).reduce((out, [name, v]) => out.replace(`:${name}`, v), text)

    return {
        state: state && state.status ? state : { status: 'none', windows: [] },
        view: readView(),
        checking: false,
        error: null,
        card: null,
        flaggedCount: 0,
        views: MARKS_VIEWS,

        get html() {
            return plain ? plainTextToHtml(value) : sanitizeHtml(String(value ?? ''))
        },
        get fresh() {
            return this.state.status === 'ok' && !this.state.stale
        },
        get pct() {
            return Math.round((this.state.ai_fraction || 0) * 100)
        },
        get level() {
            if (this.state.stale) {
                return 'idle'
            }
            if (this.state.status === 'ok') {
                return this.pct > 50 ? 'high' : this.pct >= 20 ? 'mid' : 'low'
            }
            return 'idle'
        },
        get badgeText() {
            if (this.state.status === 'none') {
                return this.t('not_run')
            }
            if (this.state.stale) {
                return this.t('stale')
            }
            if (this.state.status === 'ok') {
                return this.t('ai_text', { percent: this.pct })
            }
            return this.state.status === 'unsupported_language' ? this.t('english_only') : this.t('too_short')
        },
        get canJump() {
            return this.fresh && this.view !== 'off' && this.flaggedCount > 0
        },
        get checkedAt() {
            return this.state.checked_at ? new Date(this.state.checked_at).toLocaleString() : null
        },

        t(name, replacements) {
            return fill(labels[name] ?? name, replacements)
        },

        init() {
            this.$refs.text.innerHTML = this.html
            paintLayerStyle()

            painter = new MarkPainter({
                root: this.$refs.text,
                layer: this.$refs.layer,
                place: () => {
                    const frame = this.$refs.body.getBoundingClientRect()
                    const text = this.$refs.text.getBoundingClientRect()
                    const pad = parseFloat(getComputedStyle(this.$refs.text).paddingLeft) || 0

                    return { dx: -frame.left, dy: -frame.top, barX: text.left - frame.left + pad - 14 }
                },
                onCard: (card) => {
                    this.card = card
                },
                t: (text, ...args) => args.reduce((out, arg, i) => out.replace(`{${i}}`, arg), labels[CORE_STRINGS[text]] ?? text),
            })
            this.draw()

            // Filament switches the theme with a class on <html>: the marks follow it.
            themeWatch = new MutationObserver(() => {
                paintLayerStyle()
                painter?.schedule()
            })
            themeWatch.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
        },

        destroy() {
            themeWatch?.disconnect()
            painter?.destroy()
            painter = null
        },

        draw() {
            if (!painter) {
                return
            }

            const blocks = collectBlocks(this.$refs.text)
            // The windows number the server's lines: marks are drawn only if this page's lines are the same ones.
            const same = Array.isArray(this.state.lines) && this.state.lines.length === blocks.length && this.state.lines.every((line, i) => line === blocks[i].text)
            const marks = this.state.stale || !same ? [] : marksFor(blocks, this.state)

            flagged = marks.filter((mark) => mark.kind === 'ai').map((mark) => mark.el)
            this.flaggedCount = flagged.length
            cursor = -1
            painter.update({ marks, windows: this.state.windows || [], view: this.view })
        },

        setView(view) {
            this.view = view
            this.card = null
            writeView(view)
            this.draw()
        },

        onKey(event) {
            const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key]

            if (!step) {
                return
            }

            event.preventDefault()

            const next = MARKS_VIEWS[(MARKS_VIEWS.indexOf(this.view) + step + MARKS_VIEWS.length) % MARKS_VIEWS.length]

            this.setView(next)
            this.$nextTick(() => this.$refs.views?.querySelector(`[data-view="${next}"]`)?.focus())
        },

        next() {
            if (!this.canJump) {
                return
            }

            cursor = (cursor + 1) % flagged.length
            flagged[cursor].scrollIntoView({ block: 'center', behavior: 'smooth' })
        },

        async recheck() {
            this.checking = true
            this.error = null

            try {
                // The server builds the lines from the record itself; only the entry's key goes up.
                const answer = await this.$wire.callSchemaComponentMethod(key, 'check')

                if (!answer || answer.error) {
                    this.error = answer?.error || this.t('failed')
                } else {
                    this.state = answer
                    this.$nextTick(() => this.draw())
                }
            } catch (e) {
                this.error = this.t('failed')
            } finally {
                this.checking = false
            }
        },
    }
}
