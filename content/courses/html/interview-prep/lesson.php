<h2>Understand the topic</h2>
<p>Prepare to explain decisions rather than recite tag definitions. Useful questions compare semantics, form behavior, accessibility, and resource loading. Answer with a short principle, a concrete example, and a tradeoff where relevant. If you are unsure about browser support or a specialized attribute, explain how you would verify it in documentation and test the target browsers.</p>
<h2>Worked example</h2>
<pre><code>&lt;details&gt;&lt;summary&gt;Why use a button rather than a clickable div?&lt;/summary&gt;&lt;p&gt;A button provides native focus, keyboard activation, and action semantics.&lt;/p&gt;&lt;/details&gt;
&lt;details&gt;&lt;summary&gt;How do id and name differ?&lt;/summary&gt;&lt;p&gt;id identifies a DOM element; name identifies a submitted form value.&lt;/p&gt;&lt;/details&gt;
&lt;details&gt;&lt;summary&gt;Why validate again on the server?&lt;/summary&gt;&lt;p&gt;Client requests can bypass browser constraints and must be checked by the receiving service.&lt;/p&gt;&lt;/details&gt;</code></pre>
<p>The answers connect markup to behavior. Expand them with examples from your own website project.</p>
<h2>Practice</h2>
<p>Explain the difference between decorative and informative image alternatives.</p>
<details><summary>Show a suggested answer</summary><pre><code>Informative images need alternatives expressing their purpose. Pure decorations normally use alt=&quot;&quot; so they do not add unnecessary announcements.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not claim every browser behaves identically. State the behavior you rely on and how you would test it.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
