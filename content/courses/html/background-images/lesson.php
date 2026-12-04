<h2>Understand the topic</h2>
<p>A CSS background image is part of presentation rather than document content. It has no alt attribute, so meaningful information must also exist in text or an img element. background-size controls sizing, background-repeat controls repetition, and background-position controls alignment. Always supply a fallback color and ensure foreground text remains readable.</p>
<h2>Worked example</h2>
<pre><code>&lt;section style=&quot;background: #f0fdf4 url(/assets/icons/kanbritech_favicon.png) right 1rem center / 48px 48px no-repeat; padding: 2rem 5rem 2rem 1rem; color: #14532d;&quot;&gt;
  &lt;h2&gt;Academy notices&lt;/h2&gt;
  &lt;p&gt;Registration opens on Monday.&lt;/p&gt;
&lt;/section&gt;</code></pre>
<p>The emblem is decorative because the heading already identifies the content. The fallback background color remains if the file is unavailable.</p>
<h2>Practice</h2>
<p>Set a non-repeating decorative background image at the top right of a header.</p>
<details><summary>Show a suggested answer</summary><pre><code>header { background-image: url(&quot;decoration.png&quot;); background-repeat: no-repeat; background-position: right top; }</code></pre></details>
<h2>Common mistake</h2>
<p>Do not put essential instructions only inside a background image. They may disappear in print, high contrast modes, or failed downloads.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
