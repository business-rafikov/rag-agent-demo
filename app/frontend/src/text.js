import MarkdownIt from 'markdown-it'

// HTML in an answer is shown as text. Links and pictures are switched off, so an answer cannot load anything. An answer has
// only paragraphs, lists, bold text and tables; the backend removes everything else (AnswerFormat).
const markdown = new MarkdownIt({ html: false, linkify: false, breaks: true }).disable([
  'link',
  'image',
  'autolink',
  'reference',
  'html_inline',
  'html_block',
  'code',
  'fence',
  'backticks',
  'heading',
  'lheading',
  'hr',
  'blockquote',
])

// Markers such as [[1]] become buttons that open the source. This is done only in plain text, never inside a tag or code.
markdown.renderer.rules.text = (tokens, index) =>
  markdown.utils
    .escapeHtml(tokens[index].content)
    .replace(
      /\s*\[\[(\d{1,3})\]\]/g,
      '<button type="button" class="cite" data-number="$1" title="Open source $1">$1</button>',
    )
markdown.renderer.rules.table_open = () => '<div class="table"><table>'
markdown.renderer.rules.table_close = () => '</table></div>'

/** Markdown to HTML. */
export const render = (text) => markdown.render(text)

export const formatMoney = (value) =>
  (value ?? '') === '' ? '' : Number(value).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

/** The server sends UTC without a mark. */
export const formatTime = (value) =>
  value
    ? new Date(value.replace(' ', 'T') + 'Z').toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' })
    : ''
