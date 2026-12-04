<h2>Understand the topic</h2>
<p>Global attributes provide common features across HTML elements. id identifies an element, class groups styling hooks, lang sets language, dir sets text direction, and data-* stores custom application data. hidden removes content from normal display, while inert disables user interaction in a subtree. Use tabindex carefully and avoid positive values that reorder keyboard navigation.</p>
<h2>Worked example</h2>
<pre><code>&lt;p lang=&quot;fr&quot;&gt;Bonjour&lt;/p&gt;
&lt;p dir=&quot;auto&quot;&gt;Text direction follows the content.&lt;/p&gt;
&lt;article id=&quot;course-html&quot; class=&quot;course&quot; data-course=&quot;html&quot;&gt;&lt;h2&gt;HTML course&lt;/h2&gt;&lt;/article&gt;
&lt;p hidden&gt;This message is currently hidden.&lt;/p&gt;</code></pre>
<p>Language metadata helps pronunciation, while direction addresses layout of bidirectional text. data-course is available to JavaScript as element.dataset.course.</p>
<h2>Practice</h2>
<p>Give an article a course identifier through a custom data attribute.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;article data-course-id=&quot;html&quot;&gt;&lt;h2&gt;HTML&lt;/h2&gt;&lt;/article&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use a positive tabindex to repair an illogical source order. Fix the document order instead.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
