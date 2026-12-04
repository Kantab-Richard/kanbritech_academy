<h2>Understand the topic</h2>
<p>Use this compact reference to choose common elements by purpose. It is a starting point rather than a replacement for the full HTML specification. Check content rules and accessibility guidance when using an unfamiliar element. Prefer the element that accurately describes the content instead of choosing one only for its default visual appearance.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Common HTML elements by purpose&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Purpose&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Elements&lt;/th&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Document&lt;/th&gt;&lt;td&gt;html, head, body, title, meta, link, script&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Landmarks&lt;/th&gt;&lt;td&gt;header, nav, main, aside, footer&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Sections&lt;/th&gt;&lt;td&gt;article, section, h1-h6&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Text&lt;/th&gt;&lt;td&gt;p, strong, em, small, mark, time, code, pre&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Collections&lt;/th&gt;&lt;td&gt;ul, ol, li, dl, dt, dd&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Tables&lt;/th&gt;&lt;td&gt;table, caption, thead, tbody, tfoot, tr, th, td, colgroup, col&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Forms&lt;/th&gt;&lt;td&gt;form, label, input, select, option, textarea, button, fieldset, legend, output&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Media&lt;/th&gt;&lt;td&gt;img, picture, source, audio, video, track, iframe, canvas, svg&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Disclosure&lt;/th&gt;&lt;td&gt;details, summary, dialog&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>Each group connects a purpose to candidate elements. Some elements have specific nesting rules, such as li within a list and source inside supported media containers.</p>
<h2>Practice</h2>
<p>Choose elements for a glossary, a main navigation region, and an expandable answer.</p>
<details><summary>Show a suggested answer</summary><pre><code>Glossary: dl, dt, dd.
Navigation: nav containing links.
Expandable answer: details with summary.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use obsolete presentational elements such as font or center for new work. Use semantic HTML and CSS.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
