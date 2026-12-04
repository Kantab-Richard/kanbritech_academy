<h2>Understand the topic</h2>
<p>JavaScript can read the DOM, respond to events, and change content. A script can be inline or loaded with src. External classic scripts commonly use defer so parsing can continue and the DOM is ready before the script runs. Prefer event listeners to inline event attributes, and keep a page useful before adding optional interactive behavior.</p>
<h2>Worked example</h2>
<pre><code>&lt;button type=&quot;button&quot; id=&quot;count&quot;&gt;Add one&lt;/button&gt;
&lt;output id=&quot;total&quot; aria-live=&quot;polite&quot;&gt;0&lt;/output&gt;
&lt;script&gt;
let total = 0;
document.querySelector(&quot;#count&quot;).addEventListener(&quot;click&quot;, () =&gt; {
  document.querySelector(&quot;#total&quot;).textContent = String(++total);
});
&lt;/script&gt;</code></pre>
<p>The variable stores the count and the output displays it. Each click changes the state and updates the DOM.</p>
<h2>Practice</h2>
<p>Write a deferred script reference to an app.js file.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;script src=&quot;app.js&quot; defer&gt;&lt;/script&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>A script that queries elements before they exist can receive null. Use defer or place the script after its required elements.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
