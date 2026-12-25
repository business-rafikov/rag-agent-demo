/** Waiting times of the user interface in milliseconds. Limits that protect money or data are set in the backend. */
export const wait = Object.freeze({
  /** Until the page looks again while documents are being imported */
  import: 5000,
  /** After the last change of a filter, before documents are searched */
  typing: 250,
  /** Between two looks at an export, and how often it looks */
  export: 1000,
  exportLooks: 60,
})
