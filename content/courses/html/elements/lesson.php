<h2>Understand the topic</h2>
<p>Most HTML elements have an opening tag, content, and a closing tag. Elements can contain other elements when their content rules allow it. Nest them in a consistent order: the last element opened should normally be the first closed. Void elements such as img, input, br, and meta do not have closing tags or child content.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;Study &lt;strong&gt;one topic&lt;/strong&gt; each day.&lt;/p&gt;
&lt;p&gt;First line&lt;br&gt;Second line&lt;/p&gt;</code></pre>
<p>The paragraph contains a strong element. Its closing tag comes before the paragraph closes. The br element creates a meaningful line break and does not need an end tag.</p>
<h2>Practice</h2>
<p>Write a paragraph with an emphasized phrase using em.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p&gt;Please bring &lt;em&gt;your own notebook&lt;/em&gt; to class.&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not nest a paragraph inside another paragraph. Browsers repair invalid markup, which can produce a different DOM from the source you wrote.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
