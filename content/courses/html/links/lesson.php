<h2>Understand the topic</h2>
<p>An anchor with href navigates to a URL, a file, or a location within a page. Use descriptive link text so the destination makes sense outside its surrounding sentence. Relative URLs point within your project; absolute URLs include the destination scheme and host. mailto links request an email application rather than sending a message automatically.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;&lt;a href=&quot;https://example.com&quot;&gt;Visit the example website&lt;/a&gt;&lt;/p&gt;
&lt;p&gt;&lt;a href=&quot;#contact&quot;&gt;Contact details below&lt;/a&gt;&lt;/p&gt;
&lt;section id=&quot;contact&quot;&gt;&lt;h2&gt;Contact&lt;/h2&gt;&lt;a href=&quot;mailto:hello@example.com&quot;&gt;Email the team&lt;/a&gt;&lt;/section&gt;</code></pre>
<p>The fragment #contact matches a unique id. Browser and email application settings determine how the mailto link opens.</p>
<h2>Practice</h2>
<p>Write a link to an about.html page and a separate link to your contact section.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;a href=&quot;about.html&quot;&gt;About our team&lt;/a&gt;
&lt;a href=&quot;#contact&quot;&gt;Contact the team&lt;/a&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Avoid links labelled only &quot;click here&quot;. Use a button for an action that changes the current interface rather than pretending every action is navigation.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
