import MarkdownIt from 'markdown-it'

// HTML in an answer is shown as text. Links and pictures are switched off, so an answer cannot load anything.
const markdown = new MarkdownIt({ html: false, linkify: false, breaks: true }).disable([
  'link',
  'image',
  'autolink',
  'reference',
  'html_inline',
  'html_block',
])

/** Markdown to HTML; markers such as [[1]] become buttons that open the source. */
export function render(text) {
  return markdown
    .render(text)
    .replace(
      /\s*\[\[(\d{1,3})\]\]/g,
      '<button type="button" class="cite" data-number="$1" title="Open source $1">$1</button>',
    )
    .replaceAll('<table>', '<div class="table"><table>')
    .replaceAll('</table>', '</table></div>')
}

export const money = (value) =>
  (value ?? '') === '' ? '' : Number(value).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

/** The server sends UTC without a mark. */
export const time = (value) =>
  value
    ? new Date(value.replace(' ', 'T') + 'Z').toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' })
    : ''
