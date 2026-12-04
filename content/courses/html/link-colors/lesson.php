<h2>Understand the topic</h2>
<p>Links have states such as unvisited, visited, hovered, focused, and active. CSS pseudo-classes style these states. Preserve a visible indication that text is a link, usually an underline. A keyboard focus indicator is particularly important because keyboard users need to know which control will activate next. Visited styling is restricted by browsers for privacy.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;
a { color: #1d4ed8; text-decoration: underline; }
a:visited { color: #7e22ce; }
a:hover { text-decoration-thickness: 3px; }
a:focus-visible { outline: 3px solid #15803d; outline-offset: 3px; }
&lt;/style&gt;
&lt;a href=&quot;#destination&quot;&gt;Read the destination&lt;/a&gt;
&lt;h2 id=&quot;destination&quot;&gt;Destination&lt;/h2&gt;</code></pre>
<p>The link remains underlined and receives a clear outline when focused with the keyboard. Hover is an enhancement rather than the only feedback.</p>
<h2>Practice</h2>
<p>Give keyboard focus a visible outline without removing the underline.</p>
<details><summary>Show a suggested answer</summary><pre><code>a:focus-visible { outline: 2px solid currentColor; outline-offset: 4px; }</code></pre></details>
<h2>Common mistake</h2>
<p>Do not remove outlines unless you replace them with an equally visible focus indicator.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
